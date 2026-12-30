<?php

use App\Http\Controllers\ReportsWebController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:reports.view'])->prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [ReportsWebController::class, 'index'])->name('index');
    Route::get('/export/excel', [ReportsWebController::class, 'exportExcel'])->name('export.excel');
    Route::get('/export/pdf', [ReportsWebController::class, 'exportPdf'])->name('export.pdf');
});
