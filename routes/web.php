<?php

use App\Http\Controllers\ReportUiController;
use App\Http\Controllers\Reports\TimeseriesController;
use App\Http\Controllers\SprintController;
use App\Http\Controllers\SprintSnapshotController;
use App\Http\Controllers\Wallboard\WallboardController;
use App\Livewire\Reports\VelocityTable;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

require __DIR__.'/settings.php';

Route::get('/wallboard', [WallboardController::class, 'index'])->name('wallboard.index');
Route::get('/wallboard/sprints/{sprint}', [WallboardController::class, 'sprint'])->name('wallboard.sprint');
Route::post('/wallboard/sprints/{sprint}/sync', [WallboardController::class, 'sync'])->name('wallboard.sprint.sync');

Route::middleware(['auth', 'verified'])->group(function () {
    // Sprints (index/show/store/update)
    Route::resource('sprints', SprintController::class)->only(['index', 'show', 'store', 'update']);
    Route::get('/sprints/{sprint}/snapshots', [SprintSnapshotController::class, 'index'])->name('sprints.snapshots.index');
    Route::get('/sprints/{sprint}/snapshots/{snapshot}', [SprintSnapshotController::class, 'show'])->name('sprints.snapshots.show');

    Route::get('/reports', [ReportUiController::class, 'index'])->name('reports.index');
    Route::get('/reports/velocity', VelocityTable::class)->name('reports.velocity');
    Route::get('/reports/timeseries', [TimeseriesController::class, 'index'])->name('reports.timeseries');
});
