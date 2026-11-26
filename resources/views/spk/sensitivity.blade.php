<x-app-layout>
    <x-slot name="header"><h1>Uji sensitivitas</h1></x-slot>
    <div class="spk-dashboard space-y-4">
        @if ($scenarios)
            <section class="spk-card p-5">
                <h2 class="mb-2 font-bold">Simulasi bobot</h2>
                <p class="mb-4">Total bobot harus 100%. Hasil simulasi hanya berlaku di halaman ini.</p>
                <x-input-error :messages="$errors->all()" />
                <form method="POST" action="{{ route('sensitivity.simulate') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
                        @foreach ($settings['labels'] as $i => $label)
                            <label class="text-sm">{{ $label }} (%)
                                <input name="weights[]" type="number" min="0" max="100" step="0.01" required value="{{ old('weights.'.$i, $settings['weights'][$i]) }}" class="mt-1 block w-full rounded-md border-slate-300">
                            </label>
                        @endforeach
                    </div>
                    <button class="spk-button">Simulasikan bobot</button>
                </form>
            </section>
            <section class="spk-card overflow-x-auto p-5">
                <h2 class="mb-4 font-bold">Peringkat SAW dan TOPSIS per skenario</h2>
                <table class="w-full text-left text-sm">
                    <thead><tr><th scope="col" class="p-2">Cabang</th>@foreach ($scenarios as $name => $rows)<th scope="col" class="p-2">{{ $name }}<br>SAW / TOPSIS</th>@endforeach</tr></thead>
                    <tbody class="divide-y">
                        @php($byBranch = array_map(fn ($rows) => collect($rows)->keyBy('branch'), $scenarios))
                        @foreach (reset($byBranch)->keys()->sort() as $branch)
                            <tr><th scope="row" class="p-2">{{ $branch }}</th>
                                @foreach ($byBranch as $rows)
                                    <td class="p-2">{{ $rows[$branch]['saw_rank'] }} / {{ $rows[$branch]['topsis_rank'] }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @else
            <p class="spk-card p-5">Uji sensitivitas tersedia setelah data per kriteria tersimpan.</p>
        @endif
    </div>
</x-app-layout>
