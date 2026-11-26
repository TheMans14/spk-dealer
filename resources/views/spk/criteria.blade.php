<x-app-layout>
    <x-slot name="header"><h1>Kriteria dan bobot</h1></x-slot>
    <section class="spk-card mx-auto my-8 max-w-3xl space-y-5 p-6">
        @if(session('status')) <p role="status">{{ session('status') }}</p> @endif
        <form method="POST" action="{{ route('weights.update') }}" class="space-y-4">
            @csrf
            @method('PATCH')
            <p>Total bobot harus 100%. Pengaturan ini berlaku untuk evaluasi berikutnya.</p>
            <x-input-error :messages="$errors->all()" />
            @foreach ($settings['labels'] as $i => $label)
                <div class="grid gap-3 sm:grid-cols-[1fr_9rem_7rem]">
                    <label>C{{ $i + 1 }} · Nama kriteria
                        <input name="labels[]" required maxlength="100" value="{{ old('labels.'.$i, $label) }}" class="mt-1 block w-full rounded-md border-slate-300">
                    </label>
                    <label>Arah penilaian
                        <select name="directions[]" class="mt-1 block w-full rounded-md border-slate-300">
                            <option value="benefit" @selected(old('directions.'.$i, $settings['directions'][$i]) === 'benefit')>Makin tinggi</option>
                            <option value="cost" @selected(old('directions.'.$i, $settings['directions'][$i]) === 'cost')>Makin rendah</option>
                        </select>
                    </label>
                    <label>Bobot (%)
                        <input name="weights[]" type="number" min="0" max="100" step="0.01" required value="{{ old('weights.'.$i, $settings['weights'][$i]) }}" class="mt-1 block w-full rounded-md border-slate-300">
                    </label>
                </div>
            @endforeach
            <button class="spk-button">Simpan kriteria dan bobot</button>
        </form>
        @if ($latest)
            <form method="POST" action="{{ route('calculations.store') }}">
                @csrf
                <button class="spk-button spk-button-light">Hitung ulang data terakhir</button>
            </form>
        @endif
    </section>
</x-app-layout>
