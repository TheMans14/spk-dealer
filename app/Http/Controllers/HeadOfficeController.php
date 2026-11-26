<?php

namespace App\Http\Controllers;

use App\Models\CalculationRun;
use App\Services\SpkRanking;
use App\Services\WorkbookEvaluation;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use JsonException;
use RuntimeException;

class HeadOfficeController extends Controller
{
    public function __construct(private SpkRanking $ranking) {}

    public function dashboard()
    {
        $latest = $this->latest();
        $results = $this->explainedResults($latest);

        return view('dashboard', [
            'runCount' => CalculationRun::count(),
            'latestEvaluation' => $latest,
            'results' => $results,
            'simulationBase' => $latest && count($latest->bobot_json ?? []) === 6 && $this->hasMatrix($results) ? [
                'weights' => array_map(fn ($weight) => round($weight * 100, 8), array_values($latest->bobot_json)),
                'labels' => $latest->workbook_result['criteria']['labels'] ?? SpkRanking::LABELS,
            ] : null,
            'recentRuns' => CalculationRun::latest('id')->limit(4)->get(),
        ]);
    }

    public function criteria()
    {
        return view('spk.criteria', ['settings' => $this->ranking->settings(), 'latest' => $this->latest()]);
    }

    public function updateCriteria(Request $request)
    {
        $settings = $this->validateWeights($request, true);
        DB::table('spk_settings')->upsert([
            ['id' => 1, 'criteria' => json_encode($settings, JSON_THROW_ON_ERROR)],
        ], ['id'], ['criteria']);

        return back()->with('status', 'Kriteria dan bobot tersimpan.');
    }

    public function import(Request $request, WorkbookEvaluation $evaluation)
    {
        $request->validate(['workbook' => ['required', 'file', 'extensions:xlsx', 'mimes:xlsx', 'max:10240']]);
        $file = $request->file('workbook');
        try {
            $evaluation->evaluate($request->user(), $file->getRealPath(), $file->getClientOriginalName());
        } catch (JsonException|RuntimeException $error) {
            report($error);
            throw ValidationException::withMessages(['workbook' => 'Workbook tidak dapat diproses. Pastikan Sheet1 dan kolom transaksi valid, serta Python tersedia.']);
        }

        return redirect()->route('dashboard')->with('status', 'Evaluasi dari workbook berhasil disimpan.');
    }

    public function recalculate(Request $request, WorkbookEvaluation $evaluation)
    {
        $latest = $this->latest();
        abort_unless($latest && $this->hasMatrix($latest->workbook_result['results']), 404);
        $evaluation->save($request->user(), $latest->nama, $latest->workbook_result['summary'], $latest->workbook_result['results']);

        return redirect()->route('dashboard')->with('status', 'Perhitungan baru telah disimpan.');
    }

    public function preview(Request $request, CalculationRun $run)
    {
        $results = $run->workbook_result['results'] ?? [];
        abort_unless($this->hasMatrix($results), 404);
        $data = $request->validate([
            'weights' => ['required', 'array', 'list', 'size:6'],
            'weights.*' => ['required', 'numeric', 'between:0,100'],
        ]);
        abort_unless(array_sum($data['weights']) > 0, 422, 'Isi minimal satu bobot.');
        $criteria = $run->workbook_result['criteria'] ?? [];

        return response()->json($this->ranking->rank(
            $results,
            $this->ranking->weights($data['weights']),
            $criteria['directions'] ?? SpkRanking::DIRECTIONS,
        ));
    }

    public function sensitivity(Request $request)
    {
        $latest = $this->latest();
        $settings = $this->ranking->settings();
        $base = $latest?->workbook_result['results'] ?? [];
        $scenarios = [];
        if ($this->hasMatrix($base)) {
            foreach (['Bobot tersimpan' => $settings['weights'], 'Skenario B' => [35, 20, 10, 15, 15, 5],
                'Skenario C' => [40, 25, 10, 10, 10, 5]] as $name => $weights) {
                $scenarios[$name] = $this->ranking->rank($base, $this->ranking->weights($weights), $settings['directions']);
            }
            if ($request->isMethod('post')) {
                $settings['weights'] = $this->validateWeights($request)['weights'];
                $scenarios['Simulasi Anda'] = $this->ranking->rank($base, $this->ranking->weights($settings['weights']), $settings['directions']);
            }
        }

        return view('spk.sensitivity', compact('settings', 'scenarios'));
    }

    public function export()
    {
        $run = $this->latest();
        abort_unless($run, 404, 'Belum ada hasil yang bisa diunduh.');
        $results = $this->explainedResults($run);
        $pdf = new Dompdf;
        $pdf->loadHtml(view('spk.report', compact('run', 'results'))->render(), 'UTF-8');
        $pdf->setPaper('a4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="laporan-spk-'.$run->id.'.pdf"',
        ]);
    }

    private function explainedResults(?CalculationRun $run): array
    {
        $report = $run?->workbook_result ?? [];

        return $this->ranking->explain(
            $report['results'] ?? [],
            $report['criteria']['labels'] ?? SpkRanking::LABELS,
            $report['criteria']['directions'] ?? SpkRanking::DIRECTIONS,
        );
    }

    private function latest(): ?CalculationRun
    {
        return CalculationRun::whereNotNull('workbook_result')->latest('id')->first();
    }

    private function hasMatrix(array $rows): bool
    {
        return $rows !== [] && collect($rows)->every(fn ($row) => count($row['criteria'] ?? []) === 6);
    }

    private function validateWeights(Request $request, bool $labels = false): array
    {
        $rules = ['weights' => ['required', 'array', 'list', 'size:6'], 'weights.*' => ['required', 'numeric', 'between:0,100']];
        if ($labels) {
            $rules += ['labels' => ['required', 'array', 'list', 'size:6'], 'labels.*' => ['required', 'string', 'max:100'],
                'directions' => ['required', 'array', 'list', 'size:6'], 'directions.*' => ['required', 'in:benefit,cost']];
        }
        $data = $request->validate($rules);
        if (abs(array_sum($data['weights']) - 100) > 0.000001) {
            throw ValidationException::withMessages(['weights' => 'Total bobot harus 100%.']);
        }

        return $data;
    }
}
