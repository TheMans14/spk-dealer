<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(): View
    {
        return view('admin.users', ['users' => User::orderBy('id')->paginate(20)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'lowercase', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', 'max:72', Password::defaults()],
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        $user = new User($data);
        $user->forceFill(['role' => $data['role']])->save();

        return back()->with('status', 'Pengguna ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['required', 'boolean'],
        ]);

        abort_if($request->user()->is($user), 403);

        DB::transaction(function () use ($request, $user, $data) {
            $this->lockAndAuthorize($request);
            $target = User::lockForUpdate()->findOrFail($user->id);
            if (! $data['is_active']) {
                $target->setRememberToken(null);
            }
            $target->forceFill($data)->save();
            if (! $target->is_active) {
                $this->deleteSessions($target);
            }
        });

        return back()->with('status', 'Hak akses pengguna diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 403);

        DB::transaction(function () use ($request, $user) {
            $this->lockAndAuthorize($request);
            $target = User::lockForUpdate()->findOrFail($user->id);
            $this->deleteSessions($target);
            $target->delete();
        });

        return back()->with('status', 'Pengguna dihapus.');
    }

    private function lockAndAuthorize(Request $request): void
    {
        $admins = User::where('role', UserRole::AdminPusat)->where('is_active', true)
            ->orderBy('id')->lockForUpdate()->get();

        abort_unless($admins->contains($request->user()), 403);
    }

    private function deleteSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))
                ->where('user_id', $user->id)->delete();
        }
    }
}
