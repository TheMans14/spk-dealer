<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class SpkRanking
{
    public const LABELS = ['Penjualan bersih', 'Unit terjual', 'Rata-rata nilai transaksi', 'Tingkat pembatalan', 'Tingkat refund', 'Pertumbuhan semester'];

    public const DIRECTIONS = ['benefit', 'benefit', 'benefit', 'cost', 'cost', 'benefit'];

    public const DEFAULT_WEIGHTS = [30, 20, 10, 15, 15, 10];

    public function settings(): array
    {
        $saved = DB::table('spk_settings')->where('id', 1)->value('criteria');

        return $saved ? json_decode($saved, true, flags: JSON_THROW_ON_ERROR) + ['directions' => self::DIRECTIONS]
            : ['labels' => self::LABELS, 'weights' => self::DEFAULT_WEIGHTS, 'directions' => self::DIRECTIONS];
    }

    public function weights(array $percentages): array
    {
        return array_combine(['C1', 'C2', 'C3', 'C4', 'C5', 'C6'],
            array_map(fn ($value) => (float) $value / array_sum($percentages), $percentages));
    }

    public function rank(array $results, array $weights, array $directions = self::DIRECTIONS): array
    {
        $weights = array_values($weights);
        $columns = array_map(fn ($index) => array_map(fn ($row) => $row['criteria'][$index], $results), range(0, 5));
        $best = $worst = $weighted = [];
        foreach ($columns as $i => $column) {
            $cost = ($directions[$i] === 'cost');
            $reference = $cost ? min($column) : max($column);
            $norm = sqrt(array_sum(array_map(fn ($value) => $value ** 2, $column)));
            foreach ($column as $j => $value) {
                $normalized = $cost ? ($value == 0 ? 1 : $reference / $value) : ($reference == 0 ? 0 : $value / $reference);
                $results[$j]['saw_value'] = ($i === 0 ? 0 : $results[$j]['saw_value']) + $weights[$i] * $normalized;
                $weighted[$j][$i] = $norm == 0 ? 0 : $weights[$i] * $value / $norm;
            }
            $values = array_column($weighted, $i);
            $best[$i] = $cost ? min($values) : max($values);
            $worst[$i] = $cost ? max($values) : min($values);
        }

        foreach ($weighted as $j => $row) {
            $plus = sqrt(array_sum(array_map(fn ($x, $y) => ($x - $y) ** 2, $row, $best)));
            $minus = sqrt(array_sum(array_map(fn ($x, $y) => ($x - $y) ** 2, $row, $worst)));
            $results[$j]['topsis_value'] = ($plus + $minus) == 0 ? 0.5 : $minus / ($plus + $minus);
        }

        foreach (['saw', 'topsis'] as $method) {
            usort($results, fn ($a, $b) => ($b[$method.'_value'] <=> $a[$method.'_value']) ?: strcmp($a['branch'], $b['branch']));
            foreach ($results as $index => &$result) {
                $result[$method.'_rank'] = $index + 1;
            }
            unset($result);
        }

        return $results;
    }

    public function explain(array $results, array $labels = self::LABELS, array $directions = self::DIRECTIONS): array
    {
        if (! $results || collect($results)->contains(fn ($row) => count($row['criteria'] ?? []) !== 6)) {
            return $results;
        }

        $stats = array_map(function ($index) use ($results) {
            $values = array_map(fn ($row) => $row['criteria'][$index], $results);

            return [array_sum($values) / count($values), max($values) - min($values)];
        }, range(0, 5));

        foreach ($results as &$row) {
            $deviations = [];
            foreach ($stats as $i => [$average, $range]) {
                $direction = ($directions[$i] === 'cost') ? -1 : 1;
                $deviations[$i] = $range == 0 ? 0 : $direction * ($row['criteria'][$i] - $average) / $range;
            }
            arsort($deviations);
            $row['strongest'] = $labels[array_key_first($deviations)];
            $row['weakest'] = $labels[array_key_last($deviations)];
        }

        return $results;
    }
}
