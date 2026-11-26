<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\WorkbookEvaluation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Gate;
use JsonException;
use RuntimeException;

class EvaluateWorkbook extends Command
{
    protected $signature = 'spk:evaluate-workbook {file} {--user= : Email Admin Pusat} {--python= : Executable Python dengan openpyxl}';

    protected $description = 'Hitung dan simpan peringkat SAW serta TOPSIS dari Sheet1 file transaksi Excel';

    public function handle(WorkbookEvaluation $evaluation): int
    {
        $creator = User::whereEmail($this->option('user'))->first();
        if (! $creator || ! Gate::forUser($creator)->allows('run-calculation')) {
            $this->error('Isi --user dengan email Admin Pusat aktif.');

            return self::FAILURE;
        }

        $file = realpath($this->argument('file'));
        if (! $file || ! is_file($file) || strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'xlsx') {
            $this->error('File .xlsx tidak ditemukan.');

            return self::FAILURE;
        }

        try {
            $run = $evaluation->evaluate($creator, $file, basename($file), $this->option('python'));
        } catch (JsonException|RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        $this->info("Evaluasi #{$run->id} tersimpan.");

        return self::SUCCESS;
    }
}
