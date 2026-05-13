<?php

use App\Http\Controllers\ApiLedgerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\SignalLabController;
use App\Http\Controllers\TokenController;
use App\Http\Controllers\WatchlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/tokens/{token}', [TokenController::class, 'show'])->name('tokens.show');
Route::get('/signal-lab', SignalLabController::class)->name('signal-lab');
Route::get('/api-ledger', ApiLedgerController::class)->name('ledger');
Route::get('/reports/{report:slug}', [ReportController::class, 'show'])->name('reports.show');

Route::middleware(['local.operator', 'throttle:6,1'])->group(function (): void {
    Route::post('/scans', [ScanController::class, 'store'])->name('scans.store');
    Route::put('/tokens/{token}/watchlist', [WatchlistController::class, 'update'])->name('watchlist.update');
    Route::post('/reports/{scanRun}', [ReportController::class, 'store'])->name('reports.store');
});
