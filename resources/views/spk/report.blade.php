<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Evaluasi Cabang</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #15253a; font-size: 10pt; }
        h1 { margin-bottom: 4pt; } table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccd6df; padding: 5pt; text-align: left; }
        th { background: #eaf3f2; }
    </style>
</head>
<body>
    <h1>Laporan Evaluasi Cabang Dealer</h1>
    <p>Evaluasi #{{ $run->id }} · {{ $run->nama }} · {{ $run->creator_name }} · {{ $run->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
    <table>
        <thead><tr><th>Cabang</th><th>Peringkat SAW</th><th>Nilai SAW</th><th>Peringkat TOPSIS</th><th>Nilai TOPSIS</th><th>Terkuat</th><th>Terlemah</th><th>Pembinaan</th></tr></thead>
        <tbody>
            @foreach (collect($results)->sortBy('saw_rank') as $row)
                <tr>
                    <td>{{ $row['branch'] }}</td>
                    <td>{{ $row['saw_rank'] }}</td>
                    <td>{{ number_format($row['saw_value'], 4, ',', '.') }}</td>
                    <td>{{ $row['topsis_rank'] }}</td>
                    <td>{{ number_format($row['topsis_value'], 4, ',', '.') }}</td>
                    <td>{{ $row['strongest'] ?? '–' }}</td>
                    <td>{{ $row['weakest'] ?? '–' }}</td>
                    <td>{{ count($results) >= 3 && $row['saw_rank'] > count($results) - 3 ? 'Perlu pembinaan' : '–' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p>Pembinaan mengikuti tiga peringkat terbawah SAW. Kriteria dibandingkan dengan rata-rata cabang, disesuaikan dengan arah penilaian dan rentang nilai.</p>
</body>
</html>
