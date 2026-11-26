<section class="spk-card spk-weights">
    <h2 class="text-lg font-bold">Simulasi bobot</h2>
    <p class="mt-1 text-sm text-slate-600">Geser bobot untuk membandingkan hasil. Simulasi tidak disimpan dan PDF tetap memakai hasil resmi.</p>
    <div class="my-5 space-y-4">
        @foreach ($simulationBase['labels'] as $i => $label)
            <div>
                <div class="flex items-center justify-between gap-3 text-sm">
                    <label for="preview-weight-{{ $i }}">C{{ $i + 1 }} · {{ $label }}</label>
                    <output for="preview-weight-{{ $i }}" data-weight-value class="font-bold tabular-nums">{{ $simulationBase['weights'][$i] }}%</output>
                </div>
                <input id="preview-weight-{{ $i }}" data-weight-input type="range" min="0" max="100" step="any"
                    value="{{ $simulationBase['weights'][$i] }}" class="mt-2 w-full accent-teal-700">
            </div>
        @endforeach
    </div>
    <button type="button" data-preview-reset class="spk-button spk-button-light">Kembalikan bobot dasar</button>
    <p class="mt-3 text-sm text-slate-600">Total input <strong data-weight-total>100%</strong>. Bobot efektif dinormalisasi menjadi 100%.</p>
    <p class="mt-1 text-sm font-semibold text-teal-800" role="status" data-preview-status>Menampilkan hasil resmi.</p>
</section>
