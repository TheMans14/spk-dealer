<?php

use App\Http\Controllers\HeadOfficeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserManagementController;
use App\Http\Middleware\EnsureActiveAccount;
use App\Models\CalculationRun;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsureActiveAccount::class])->group(function () {
    Route::redirect('/', '/dashboard');
    Route::get('/dashboard', [HeadOfficeController::class, 'dashboard'])->name('dashboard');
    Route::get('/riwayat', fn () => view('calculations.history', [
        'runs' => CalculationRun::latest()->orderByDesc('id')->paginate(20),
    ]))->can('view-history')->name('calculations.history');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->can('manage-users')->name('profile.destroy');

    Route::middleware('can:manage-users')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserManagementController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::view('/impor', 'spk.import')->can('import-data')->name('imports.create');
    Route::post('/impor', [HeadOfficeController::class, 'import'])->can('import-data')->name('imports.store');
    Route::get('/bobot', [HeadOfficeController::class, 'criteria'])->can('update-weights')->name('weights.edit');
    Route::patch('/bobot', [HeadOfficeController::class, 'updateCriteria'])->can('update-weights')->name('weights.update');
    Route::post('/perhitungan', [HeadOfficeController::class, 'recalculate'])->can('run-calculation')->name('calculations.store');
    Route::post('/dashboard/simulasi/{run}', [HeadOfficeController::class, 'preview'])->name('dashboard.preview');
    Route::get('/sensitivitas', [HeadOfficeController::class, 'sensitivity'])->name('sensitivity.index');
    Route::post('/sensitivitas', [HeadOfficeController::class, 'sensitivity'])->name('sensitivity.simulate');
    Route::get('/laporan/ekspor', [HeadOfficeController::class, 'export'])->can('export-report')->name('reports.export');
});

require __DIR__.'/auth.php';
