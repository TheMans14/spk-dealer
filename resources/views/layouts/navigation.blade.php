<nav x-data="{ open: false }" class="spk-nav bg-white">
    <div class="mx-auto flex min-h-16 max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-3 lg:px-8">
        <a href="{{ route('dashboard') }}"><x-spk-brand /></a>

        <button type="button" class="rounded-md border border-slate-300 px-3 py-2 text-sm xl:hidden"
            @click="open = ! open" :aria-expanded="open" aria-controls="office-nav">Menu</button>

        <div id="office-nav" class="hidden w-full flex-col gap-3 xl:flex xl:w-auto xl:flex-1 xl:flex-row xl:items-center xl:justify-between"
            :class="{ '!flex': open }">
            <div class="flex flex-wrap gap-4 text-sm font-semibold text-slate-700">
                @php
                    $links = ['dashboard' => 'Dasbor', 'sensitivity.index' => 'Sensitivitas'];
                    if (auth()->user()->can('manage-users')) {
                        $links += ['imports.create' => 'Impor', 'weights.edit' => 'Kriteria dan bobot',
                            'calculations.history' => 'Riwayat', 'admin.users.index' => 'Kelola pengguna'];
                    }
                @endphp
                @foreach ($links as $route => $label)
                    <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif
                        @class(['hover:underline', 'spk-link' => request()->routeIs($route)])>{{ $label }}</a>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-4 text-sm">
                <a class="spk-link" href="{{ route('profile.edit') }}">Profil</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="font-semibold text-slate-700 hover:underline">Keluar</button>
                </form>
            </div>
        </div>
    </div>
</nav>
