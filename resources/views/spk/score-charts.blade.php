<div class="mb-4 grid gap-4 lg:grid-cols-2">
    @foreach (['saw' => 'SAW', 'topsis' => 'TOPSIS'] as $key => $method)
        @php($scale = max(1, $ranking->max(fn ($row) => abs($row[$key.'_value']))))
        <section class="spk-card spk-recent" data-preview-chart="{{ $key }}">
            <header><h2>Nilai preferensi {{ $method }}</h2></header>
            <ul class="space-y-2 p-4">
                @foreach ($ranking->sortBy($key.'_rank') as $row)
                    <li data-branch="{{ $row['branch'] }}" class="spk-score-bar">
                        <span>{{ $row['branch'] }}</span>
                        <span class="spk-score-track" aria-hidden="true">
                            <span @class(['spk-score-fill', 'spk-score-negative' => $row[$key.'_value'] < 0])
                                style="width: {{ abs($row[$key.'_value']) / $scale * 100 }}%"></span>
                        </span>
                        <span data-bar-score class="text-right tabular-nums">{{ number_format($row[$key.'_value'], 4, ',', '.') }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
