<?php

use App\Http\Controllers\AdminDataController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ImportHistoryController;
use App\Http\Controllers\PreviewModeController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\RevenueSummaryController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\TargetController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/api/v1/revenue-summary', [RevenueSummaryController::class, 'show'])->name('api.v1.revenue-summary');
Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');
Route::get('/api/segmen/publik/potentials', [DashboardController::class, 'publicPotentials'])->name('api.segment.public.potentials');
Route::get('/segmen/publik', [DashboardController::class, 'segment'])->defaults('segment', 'PUBLIK')->name('segment.publik');
Route::get('/segmen/pln', [DashboardController::class, 'segment'])->defaults('segment', 'PLN')->name('segment.pln');
Route::get('/performa-sales', [DashboardController::class, 'performance'])->name('performance.index');
Route::get('/sales', [SalesController::class, 'index'])->name('sales.index');
Route::get('/api/sales-performance', [SalesController::class, 'data'])->name('sales.data');
Route::get('/laporan', [DashboardController::class, 'reports'])->name('reports.index');
Route::get('/export/laporan.csv', ReportExportController::class)->name('reports.export');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/upload-excel', [ImportController::class, 'index'])->name('upload.index');
    Route::post('/upload-excel', [ImportController::class, 'store'])->name('upload.store');
    Route::get('/target-rkap', [TargetController::class, 'index'])->name('targets.index');
    Route::post('/target-rkap', [TargetController::class, 'store'])->name('targets.store');
    Route::get('/riwayat-upload', [ImportHistoryController::class, 'index'])->name('import-history.index');
    Route::get('/kelola-data', [AdminDataController::class, 'index'])->name('data.index');
    Route::post('/kelola-data/sales', [AdminDataController::class, 'storeCanonicalSales'])->name('data.sales.store');
    Route::delete('/kelola-data/sales/{salesAlias}', [AdminDataController::class, 'destroyCanonicalSales'])->name('data.sales.destroy');
    Route::post('/kelola-data/sales-aliases', [AdminDataController::class, 'storeAlias'])->name('data.aliases.store');
    Route::delete('/kelola-data/sales-aliases/{salesAlias}', [AdminDataController::class, 'destroyAlias'])->name('data.aliases.destroy');
    Route::put('/kelola-data/settings', [AdminDataController::class, 'updateSettings'])->name('data.settings.update');
    Route::post('/pratinjau', [PreviewModeController::class, 'update'])->name('preview.update');
});

Route::middleware(['auth', 'role:admin'])->group(function (): void {
    Route::get('/upload', [ImportController::class, 'index'])->name('admin.upload.shortcut');
    Route::get('/riwayat-upload', [ImportHistoryController::class, 'index'])->name('admin.import-history.shortcut');
    Route::get('/kelola-data', [AdminDataController::class, 'index'])->name('admin.data.shortcut');
    Route::get('/target-tahunan', [TargetController::class, 'index'])->name('admin.targets.annual');
    Route::post('/target-tahunan', [TargetController::class, 'store'])->name('admin.targets.store-annual');
});
