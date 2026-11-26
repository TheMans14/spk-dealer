<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\CalculationRunRecorder;
use App\Services\SpkRanking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeadOfficeAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_leadership_cannot_access_admin_routes(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withoutVite();

        $this->get(route('imports.create'))->assertForbidden();
        $this->post(route('imports.store'))->assertForbidden();
        $this->get(route('weights.edit'))->assertForbidden();
        $this->patch(route('weights.update'))->assertForbidden();
        $this->post(route('calculations.store'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->post(route('admin.users.store'))->assertForbidden();
        $this->patch(route('admin.users.update', $user))->assertForbidden();
        $this->delete(route('admin.users.destroy', $user))->assertForbidden();
        $this->get(route('calculations.history'))->assertForbidden();
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('sensitivity.index'))->assertOk();
    }

    public function test_leadership_can_simulate_and_download_pdf_without_saving_changes(): void
    {
        $admin = User::factory()->create(['role' => UserRole::AdminPusat]);
        $ranking = app(SpkRanking::class);
        $raw = array_map(fn ($i) => [
            'branch' => "Cabang {$i}",
            'criteria' => [$i * 100, $i, $i * 5, 0.1, 0.2, $i / 50],
        ], range(1, 10));
        $weights = $ranking->weights(SpkRanking::DEFAULT_WEIGHTS);
        $run = app(CalculationRunRecorder::class)->record($admin, 'Evaluasi', 'SAW dan TOPSIS', $weights);
        $run->forceFill(['workbook_result' => [
            'summary' => ['transactions' => 10, 'sales' => 1000, 'units' => 10],
            'results' => $ranking->rank($raw, $weights),
        ]])->save();

        $this->actingAs(User::factory()->create())->withoutVite();
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('Cabang 10')->assertSee('Terkuat')->assertSee('Terlemah')->assertSee('Unduh laporan PDF');
        $this->assertSame(3, substr_count($this->get(route('dashboard'))->getContent(), 'Perlu pembinaan'));
        $this->post(route('sensitivity.simulate'), ['weights' => [40, 20, 10, 10, 10, 10]])
            ->assertOk()->assertSee('Simulasi Anda');
        $this->postJson(route('dashboard.preview', $run), ['weights' => [100, 31, 10, 9, 15, 9]])
            ->assertOk()->assertJsonCount(10)->assertJsonFragment(['branch' => 'Cabang 10']);
        $this->postJson(route('dashboard.preview', $run), ['weights' => [0, 0, 0, 0, 0, 0]])->assertUnprocessable();
        $this->assertDatabaseCount('calculation_runs', 1);
        $this->assertDatabaseCount('spk_settings', 0);

        $pdf = $this->get(route('reports.export'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_admin_can_save_criteria_and_reach_import_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::AdminPusat]))->withoutVite();
        $this->get(route('imports.create'))->assertOk();
        $this->get(route('weights.edit'))->assertOk();
        $labels = SpkRanking::LABELS;
        $labels[0] = 'Omzet bersih';
        $this->patch(route('weights.update'), ['labels' => $labels, 'directions' => SpkRanking::DIRECTIONS, 'weights' => [40, 20, 10, 10, 10, 10]])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Omzet bersih', app(SpkRanking::class)->settings()['labels'][0]);
    }
}
