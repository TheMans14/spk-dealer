<?php

namespace App\Services;

use App\Models\CalculationRun;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class CalculationRunRecorder
{
    public function record(User $creator, string $name, string $method, array $weights): CalculationRun
    {
        Gate::forUser($creator)->authorize('run-calculation');

        return $creator->calculationRuns()->create([
            'nama' => $name,
            'metode_ringkas' => $method,
            'bobot_json' => $weights,
            'creator_name' => $creator->name,
        ]);
    }
}
