<x-guest-layout>
    <x-slot name="title">Masuk</x-slot>

    <h1 class="spk-auth-title">Masuk ke dasbor</h1>
    <p class="spk-auth-intro">Masukkan email dan kata sandi akun Anda.</p>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-2 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-5">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="block mt-2 w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 my-6 text-sm">
            <label for="remember_me" class="inline-flex items-center gap-2">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-teal-700 focus:ring-teal-700" name="remember">
                {{ __('Remember me') }}
            </label>
            <a class="spk-link" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
        </div>

        <button class="spk-button w-full" type="submit">{{ __('Log in') }} <span aria-hidden="true">→</span></button>
    </form>

    <p class="spk-auth-footer">Akses khusus pengguna kantor pusat.</p>
</x-guest-layout>
