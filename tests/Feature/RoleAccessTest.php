<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\CalculationRunRecorder;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('calculations.history'))->assertRedirect(route('login'));
        $this->post(route('imports.store'))->assertRedirect(route('login'));
    }

    public function test_admin_can_create_update_deactivate_and_delete_an_account(): void
    {
        $admin = User::factory()->create(['role' => UserRole::AdminPusat]);
        $this->actingAs($admin)->withoutVite();
        $this->get(route('admin.users.index'))->assertOk();
        $this->post(route('admin.users.store'), [
            'name' => 'Staf',
            'email' => 'staf@example.com',
            'password' => 'rahasia123456',
            'password_confirmation' => 'rahasia123456',
            'role' => 'pimpinan_pusat',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $staff = User::where('email', 'staf@example.com')->firstOrFail();
        $this->assertSame(UserRole::PimpinanPusat, $staff->role);
        $this->patch(route('admin.users.update', $staff), [
            'role' => 'pimpinan_pusat',
            'is_active' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $staff->id, 'role' => 'pimpinan_pusat', 'is_active' => false]);
        $this->delete(route('admin.users.destroy', $staff))->assertRedirect();
        $this->assertModelMissing($staff);
    }

    public function test_inactive_account_cannot_log_in_or_keep_using_a_session(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_repeated_failed_logins_trigger_a_lockout(): void
    {
        $user = User::factory()->create();
        Event::fake([Lockout::class]);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'salah'])
                ->assertSessionHasErrors('email');
        }

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        Event::assertDispatched(Lockout::class);
        $this->assertGuest();
    }

    public function test_seeder_creates_both_office_roles_and_hashes_passwords(): void
    {
        config([
            'spk.admin_email' => 'admin@example.com',
            'spk.admin_password' => 'kata-sandi-untuk-tes',
            'spk.pimpinan_email' => 'pimpinan@example.com',
            'spk.pimpinan_password' => 'pimpinan-sandi-untuk-tes',
        ]);
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 2);
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertSame(UserRole::AdminPusat, $admin->role);
        $this->assertTrue(Hash::check('kata-sandi-untuk-tes', $admin->password));
        $leader = User::where('email', 'pimpinan@example.com')->firstOrFail();
        $this->assertSame(UserRole::PimpinanPusat, $leader->role);
        $this->assertTrue(Hash::check('pimpinan-sandi-untuk-tes', $leader->password));
    }

    public function test_history_retains_the_creator_name_after_account_deletion(): void
    {
        $manager = User::factory()->create(['name' => 'Siti', 'role' => UserRole::AdminPusat]);
        $run = app(CalculationRunRecorder::class)->record($manager, 'Evaluasi 2025', 'SAW dan TOPSIS', ['C1' => 0.3]);

        $run->forceFill(['workbook_result' => [
            'summary' => ['transactions' => 10000, 'sales' => 2768139000000, 'units' => 9342],
            'results' => [[
                'branch' => 'Pontianak',
                'saw_rank' => 1,
                'saw_value' => 0.899408,
                'topsis_rank' => 1,
                'topsis_value' => 0.846303,
            ]],
        ]])->save();

        $this->assertSame($manager->id, $run->created_by);
        $manager->delete();
        $this->assertNull($run->refresh()->created_by);

        $this->actingAs(User::factory()->create(['role' => UserRole::AdminPusat]))->withoutVite()
            ->get(route('calculations.history'))->assertOk()->assertSee('Siti');
        $this->get(route('dashboard'))->assertOk()->assertSee('Evaluasi 2025')->assertSee('Siti')->assertSee('Pontianak')->assertSee('0,8994');
    }
}
