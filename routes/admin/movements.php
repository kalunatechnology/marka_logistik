<?php

use App\Http\Controllers\Movement\CategoryReportController;
use App\Http\Controllers\Movement\MovementOrderController;
use Illuminate\Support\Facades\Route;

Route::get('movements/reports/export', [CategoryReportController::class, 'export'])
    ->name('movements.reports.export');

Route::controller(MovementOrderController::class)
    ->prefix('movements')
    ->name('movements.')
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/store', 'store')->name('store');
        Route::get('/control-tower', 'controlTower')->name('control-tower');
        Route::get('/{id}', 'show')->name('show');
        Route::post('/{id}/transition', 'transition')->name('transition');
        Route::post('/{id}/handoff', 'handoff')->name('handoff');
        Route::post('/{id}/reconcile', 'reconcile')->name('reconcile');
        Route::post('/{id}/quarantine-grade', 'quarantineGrade')->name('quarantine-grade');
        Route::post('/{id}/dispose', 'dispose')->name('dispose');
        Route::post('/{id}/exceptions/report', 'reportException')->name('exceptions.report');

        Route::middleware('blueprint.access:blueprint:APP_COLD_CHAIN_FOOD')->group(function () {
            Route::post('/{id}/telemetry', 'recordTelemetry')->name('telemetry');
            Route::post('/exceptions/{exceptionId}/acknowledge', 'acknowledgeException')->name('exceptions.acknowledge');
            Route::post('/exceptions/{exceptionId}/intervene', 'interveneException')->name('exceptions.intervene');
        });

        Route::middleware('blueprint.access:blueprint:APP_3PL_UNIVERSAL,APP_WAREHOUSE_DIST,APP_CORPORATE_ASSET')->group(function () {
            Route::post('/{id}/ocr/submit', 'submitOcr')->name('ocr.submit');
            Route::post('/{id}/ocr/cashier-verify', 'verifyOcrCashier')->name('ocr.cashier-verify');
            Route::post('/{id}/ocr/ar-approve', 'approveOcrAr')->name('ocr.ar-approve');
        });

        Route::post('/exceptions/{exceptionId}/resolve', 'resolveException')->name('exceptions.resolve');
    });
