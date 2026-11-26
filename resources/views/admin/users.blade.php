<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-800">Kelola pengguna</h1>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-6 p-6 text-gray-900">
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul role="alert" class="text-red-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <section class="spk-card p-5">
            <h2 class="mb-4 font-semibold">Tambah pengguna</h2>
            <form method="POST" action="{{ route('admin.users.store') }}" class="grid gap-4 sm:grid-cols-2">
                @csrf
                <label>Nama <x-text-input name="name" class="mt-1 block w-full" :value="old('name')" required /></label>
                <label>Email <x-text-input name="email" type="email" class="mt-1 block w-full" :value="old('email')" required /></label>
                <label>Kata sandi <x-text-input name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" required /></label>
                <label>Konfirmasi kata sandi <x-text-input name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" required /></label>
                <label>Peran
                    <select name="role" class="mt-1 block w-full rounded border-gray-300">
                        @foreach (\App\Enums\UserRole::cases() as $role)
                            <option value="{{ $role->value }}" @selected(old('role', 'pimpinan_pusat') === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="self-end"><x-primary-button>Tambah pengguna</x-primary-button></div>
            </form>
        </section>

        <section class="space-y-4 spk-card p-5">
            <h2 class="font-semibold">Daftar pengguna</h2>
            @foreach ($users as $user)
                <div class="flex flex-wrap items-center gap-4 border-t border-gray-200 pt-4">
                    <div class="grow">
                        <p class="font-medium">{{ $user->name }}</p>
                        <p class="break-all text-sm">{{ $user->email }}</p>
                    </div>
                    @if (auth()->user()->is($user))
                        <span>{{ $user->role->label() }} · Akun Anda</span>
                    @else
                        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="role" aria-label="Peran {{ $user->name }}" class="rounded border-gray-300">
                                @foreach (\App\Enums\UserRole::cases() as $role)
                                    <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                                @endforeach
                            </select>
                            <select name="is_active" aria-label="Status {{ $user->name }}" class="rounded border-gray-300">
                                <option value="1" @selected($user->is_active)>Aktif</option>
                                <option value="0" @selected(! $user->is_active)>Nonaktif</option>
                            </select>
                            <x-secondary-button type="submit">Simpan</x-secondary-button>
                        </form>
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Hapus pengguna ini?')">
                            @csrf
                            @method('DELETE')
                            <x-danger-button>Hapus</x-danger-button>
                        </form>
                    @endif
                </div>
            @endforeach
            {{ $users->links() }}
        </section>
    </div>
</x-app-layout>
