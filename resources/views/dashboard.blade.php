<x-app-layout>
    <div class="spk-dashboard">
        <section class="spk-dashboard-hero">
            <div>
                <p class="spk-kicker">Dasbor cabang dealer</p>
                <h1>Selamat datang, {{ auth()->user()->name }}.</h1>
                <p>Pantau riwayat evaluasi cabang dan periksa status hasil perhitungan.</p>
            </div>
            @if ($latestEvaluation)
                <a class="spk-button spk-button-light" href="{{ route('reports.export') }}">Unduh laporan PDF <span aria-hidden="true">↓</span></a>
            @endif
        </section>

        @if (session('status'))
            <p class="spk-card mt-4 p-4" role="status">{{ session('status') }}</p>
        @endif

        <div class="spk-metrics">
            <section class="spk-card spk-metric">
                <h2>Perhitungan tersimpan</h2>
                <p>{{ number_format($runCount, 0, ',', '.') }}</p>
            </section>
            <section class="spk-card spk-metric">
                <h2>Perhitungan terakhir</h2>
                <p class="spk-metric-label">
                    {{ $recentRuns->first()?->created_at?->timezone('Asia/Jakarta')?->format('d/m/Y H:i') ?? 'Belum ada' }}
                    @if ($recentRuns->isNotEmpty()) <small>WIB</small> @endif
                </p>
            </section>
            <section class="spk-card spk-metric">
                <h2>Peran akun Anda</h2>
                <p class="spk-metric-label">{{ auth()->user()->role->label() }}</p>
            </section>
        </div>

        @if ($latestEvaluation)
            @php
                $summary = $latestEvaluation->workbook_result['summary'];
                $ranking = collect($results)->sortBy('saw_rank');
            @endphp
            <div class="spk-metrics">
                <section class="spk-card spk-metric">
                    <h2>Transaksi</h2>
                    <p>{{ number_format($summary['transactions'], 0, ',', '.') }}</p>
                </section>
                <section class="spk-card spk-metric">
                    <h2>Penjualan transaksi selesai</h2>
                    <p class="spk-metric-label">Rp {{ number_format($summary['sales'], 0, ',', '.') }}</p>
                </section>
                <section class="spk-card spk-metric">
                    <h2>Unit terjual</h2>
                    <p>{{ number_format($summary['units'], 0, ',', '.') }}</p>
                </section>
            </div>

            <div @if($simulationBase) data-weight-preview="{{ route('dashboard.preview', $latestEvaluation) }}" @endif>
            <div class="mb-4 grid gap-4 sm:grid-cols-2">
                @foreach (['saw' => 'SAW', 'topsis' => 'TOPSIS'] as $key => $method)
                    @php($winner = $ranking->firstWhere($key.'_rank', 1))
                    @if ($winner)
                        <section class="spk-card spk-metric">
                            <h2>Cabang terbaik · {{ $method }}</h2>
                            <p data-winner-branch="{{ $key }}">{{ $winner['branch'] }}</p>
                            <span>Skor <span data-winner-score="{{ $key }}">{{ number_format($winner[$key.'_value'], 4, ',', '.') }}</span></span>
                        </section>
                    @endif
                @endforeach
            </div>

            <div class="spk-preview-grid">
                @if ($simulationBase)
                    @include('spk.weight-preview')
                @endif
            <section class="spk-card spk-recent mb-4">
                <header>
                    <h2>Peringkat dan perbandingan cabang</h2>
                    <p class="mt-1 text-sm text-slate-600 break-all">{{ $latestEvaluation->nama }}</p>
                    <p class="mt-2 text-sm text-slate-600">Pembinaan mengikuti tiga peringkat terbawah SAW. Alasan membandingkan tiap kriteria dengan rata-rata cabang, disesuaikan dengan arah penilaian dan rentang nilai.</p>
                </header>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-slate-700">
                            <tr>
                                <th scope="col" class="px-5 py-3">Cabang</th>
                                <th scope="col" class="px-4 py-3 text-right">Peringkat SAW</th>
                                <th scope="col" class="px-4 py-3 text-right">Nilai SAW</th>
                                <th scope="col" class="px-4 py-3 text-right">Peringkat TOPSIS</th>
                                <th scope="col" class="px-4 py-3 text-right">Nilai TOPSIS</th>
                                <th scope="col" class="px-4 py-3 text-right">Selisih peringkat</th>
                                <th scope="col" class="px-4 py-3">Ringkasan alasan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100" data-preview-ranking>
                            @foreach ($ranking as $result)
                                <tr data-branch="{{ $result['branch'] }}" @class(['bg-teal-50' => $result['saw_rank'] === 1 || $result['topsis_rank'] === 1])>
                                    <th scope="row" class="px-5 py-3 font-semibold">{{ $result['branch'] }}
                                        @php($coaching = $ranking->count() >= 3 && $result['saw_rank'] > $ranking->count() - 3)
                                        <span data-coaching @class(['mt-1 text-xs font-bold text-amber-800', 'block' => $coaching, 'hidden' => ! $coaching])>{{ $coaching ? 'Perlu pembinaan' : '' }}</span>
                                    </th>
                                    <td data-score="saw_rank" class="px-4 py-3 text-right">{{ $result['saw_rank'] }}</td>
                                    <td data-score="saw_value" class="px-4 py-3 text-right tabular-nums">{{ number_format($result['saw_value'], 4, ',', '.') }}</td>
                                    <td data-score="topsis_rank" class="px-4 py-3 text-right">{{ $result['topsis_rank'] }}</td>
                                    <td data-score="topsis_value" class="px-4 py-3 text-right tabular-nums">{{ number_format($result['topsis_value'], 4, ',', '.') }}</td>
                                    <td data-score="difference" class="px-4 py-3 text-right">{{ abs($result['saw_rank'] - $result['topsis_rank']) }}</td>
                                    <td class="min-w-52 px-4 py-3">
                                        @isset($result['strongest'])
                                            <div><strong>Terkuat:</strong> {{ $result['strongest'] }}</div>
                                            <div><strong>Terlemah:</strong> {{ $result['weakest'] }}</div>
                                        @else
                                            —
                                        @endisset
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
            </div>
            @include('spk.score-charts')
            </div>
        @endif

        @can('view-history')
        <section class="spk-card spk-recent">
            <header>
                <h2>Evaluasi terbaru</h2>
            </header>
            @forelse ($recentRuns as $run)
                <div class="spk-run-row">
                    <div><strong>{{ $run->nama }}</strong><p>{{ $run->metode_ringkas }}</p></div>
                    <span>{{ $run->creator_name }}</span>
                </div>
            @empty
                <div class="spk-empty">
                    <span class="spk-brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
                    <h3>Belum ada hasil perhitungan</h3>
                    <p>Hasil akan muncul di sini setelah evaluasi pertama tersimpan.</p>
                </div>
            @endforelse
        </section>
        @endcan
    </div>
</x-app-layout>
