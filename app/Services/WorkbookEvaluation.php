<?php

namespace App\Services;

use App\Models\CalculationRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Symfony\Component\Process\Process;

class WorkbookEvaluation
{
    public function __construct(private CalculationRunRecorder $recorder, private SpkRanking $ranking) {}

    public function evaluate(User $creator, string $path, string $name, ?string $python = null): CalculationRun
    {
        Gate::forUser($creator)->authorize('run-calculation');

        $process = new Process([
            $python ?? config('spk.python'),
            base_path('python-service/evaluate_workbook.py'),
            $path,
        ], base_path(), ['PYTHONIOENCODING' => 'utf-8'], timeout: 120);
        $process->run();
        if (! $process->isSuccessful()) {
            throw new RuntimeException(trim($process->getErrorOutput()) ?: 'Python gagal membaca workbook.');
        }

        $report = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);

        return $this->save($creator, $name, $report['summary'], $report['results']);
    }

    public function save(User $creator, string $name, array $summary, array $results): CalculationRun
    {
        $settings = $this->ranking->settings();
        $weights = $this->ranking->weights($settings['weights']);
        $criteria = ['labels' => $settings['labels'], 'directions' => $settings['directions']];
        $results = $this->ranking->rank($results, $weights, $criteria['directions']);

        return DB::transaction(function () use ($creator, $name, $weights, $summary, $results, $criteria) {
            $run = $this->recorder->record($creator->refresh(), $name, 'SAW dan TOPSIS', $weights);
            $run->forceFill(['workbook_result' => compact('summary', 'results', 'criteria')])->save();

            return $run;
        });
    }
}
