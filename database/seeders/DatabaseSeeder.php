<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->seedAccount('admin', 'Admin Pusat', UserRole::AdminPusat);
            $this->seedAccount('pimpinan', 'Pimpinan Pusat', UserRole::PimpinanPusat);
        });
    }

    private function seedAccount(string $key, string $name, UserRole $role): void
    {
        $email = config("spk.{$key}_email");
        $password = config("spk.{$key}_password");
        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
            throw new RuntimeException("Isi konfigurasi email dan kata sandi (12–72 byte) untuk {$name}.");
        }

        $user = User::firstOrNew(['email' => strtolower($email)]);
        if ($user->exists) {
            if ($user->role !== $role || ! $user->is_active) {
                throw new RuntimeException("Email {$name} sudah digunakan oleh akun lain atau akun nonaktif.");
            }

            return;
        }

        $user->forceFill(['name' => $name, 'password' => $password, 'role' => $role])->save();
    }
}
