<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-800">Riwayat perhitungan</h1>
    </x-slot>
    <div class="mx-auto max-w-6xl space-y-4 p-6 text-gray-900">
        <div class="overflow-x-auto spk-card p-5">
            <table class="w-full text-left">
                <thead><tr><th>Nama</th><th>Metode</th><th>Dijalankan oleh</th><th>Waktu</th></tr></thead>
                <tbody>
                    @forelse ($runs as $run)
                        <tr class="border-t">
                            <td class="py-2">{{ $run->nama }}</td>
                            <td>{{ $run->metode_ringkas }}</td>
                            <td>{{ $run->creator_name }}</td>
                            <td>{{ $run->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4">Belum ada perhitungan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $runs->links() }}
    </div>
</x-app-layout>
