const panel = document.querySelector('[data-weight-preview]');

if (panel) {
    const inputs = [...panel.querySelectorAll('[data-weight-input]')];
    const outputs = [...panel.querySelectorAll('[data-weight-value]')];
    const original = inputs.map(input => input.value);
    const totalLabel = panel.querySelector('[data-weight-total]');
    const status = panel.querySelector('[data-preview-status]');
    const table = panel.querySelector('[data-preview-ranking]');
    const rows = new Map([...table.rows].map(row => [row.dataset.branch, row]));
    const score = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 4, maximumFractionDigits: 4 });
    const percentage = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
    const methods = ['saw', 'topsis'];
    let timer;
    let pending;

    function showResults(results) {
        for (const result of [...results].sort((a, b) => a.saw_rank - b.saw_rank)) {
            const row = rows.get(result.branch);
            const coaching = results.length >= 3 && result.saw_rank > results.length - 3;
            for (const method of methods) {
                row.querySelector(`[data-score="${method}_rank"]`).textContent = result[`${method}_rank`];
                row.querySelector(`[data-score="${method}_value"]`).textContent = score.format(result[`${method}_value`]);
            }
            row.querySelector('[data-score="difference"]').textContent = Math.abs(result.saw_rank - result.topsis_rank);
            row.querySelector('[data-coaching]').textContent = coaching ? 'Perlu pembinaan' : '';
            row.querySelector('[data-coaching]').classList.toggle('hidden', !coaching);
            row.querySelector('[data-coaching]').classList.toggle('block', coaching);
            row.classList.toggle('bg-teal-50', result.saw_rank === 1 || result.topsis_rank === 1);
            table.append(row);
        }

        for (const method of methods) {
            const ordered = [...results].sort((a, b) => a[`${method}_rank`] - b[`${method}_rank`]);
            const winner = ordered[0];
            panel.querySelector(`[data-winner-branch="${method}"]`).textContent = winner.branch;
            panel.querySelector(`[data-winner-score="${method}"]`).textContent = score.format(winner[`${method}_value`]);
            const chart = panel.querySelector(`[data-preview-chart="${method}"] ul`);
            const bars = new Map([...chart.children].map(item => [item.dataset.branch, item]));
            const scale = Math.max(1, ...ordered.map(row => Math.abs(row[`${method}_value`])));
            for (const result of ordered) {
                const bar = bars.get(result.branch);
                const value = result[`${method}_value`];
                const fill = bar.querySelector('.spk-score-fill');
                fill.style.width = `${Math.abs(value) / scale * 100}%`;
                fill.classList.toggle('spk-score-negative', value < 0);
                bar.querySelector('[data-bar-score]').textContent = score.format(value);
                chart.append(bar);
            }
        }
    }

    function schedulePreview() {
        clearTimeout(timer);
        pending?.abort();
        const weights = inputs.map(input => Number(Number(input.value).toFixed(8)));
        const total = weights.reduce((sum, weight) => sum + weight, 0);
        outputs.forEach((output, i) => { output.value = `${percentage.format(weights[i])}%`; });
        totalLabel.textContent = `${percentage.format(total)}%`;
        if (total === 0) {
            status.textContent = 'Isi minimal satu bobot. Peringkat masih menampilkan hasil terakhir.';
            return;
        }

        const request = new AbortController();
        pending = request;
        status.textContent = 'Memperbarui peringkat…';
        timer = setTimeout(async () => {
            try {
                const response = await fetch(panel.dataset.weightPreview, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ weights }),
                    signal: request.signal,
                });
                if (!response.ok) throw new Error('Simulasi gagal.');
                const results = await response.json();
                if (request.signal.aborted) return;
                showResults(results);
                const isOriginal = weights.every((weight, i) => weight === Number(original[i]));
                status.textContent = isOriginal ? 'Menampilkan hasil resmi.' : 'Menampilkan hasil simulasi.';
            } catch {
                if (!request.signal.aborted) {
                    status.textContent = 'Simulasi gagal. Peringkat masih menampilkan hasil terakhir.';
                }
            }
        }, 140);
    }

    inputs.forEach(input => input.addEventListener('input', schedulePreview));
    panel.querySelector('[data-preview-reset]').addEventListener('click', () => {
        inputs.forEach((input, i) => { input.value = original[i]; });
        schedulePreview();
    });
}
