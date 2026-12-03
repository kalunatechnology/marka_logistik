<?php

use App\Http\Controllers\Readiness\CCReadinessController;
use App\Http\Controllers\Readiness\MPReadinessController;
use Illuminate\Support\Facades\Route;

Route::prefix('readiness')->name('readiness.')->middleware('blueprint.access:bsp_integration')->group(function () {
    Route::prefix('cc-readiness')->name('cc-readiness.')->group(function () {
        Route::controller(CCReadinessController::class)->middleware('can:view_daily_cc_readiness')->group(function () {
            Route::get('/', 'ccIndex')->name('index');
            Route::get('get-data', 'getData')->name('getdata');
            Route::get('getccoptions', 'getCCOptions')->name('getccoptions');
            Route::post('{trailer_id}/updateDaily', 'updateDaily')->name('update');
            Route::get('export', 'exportExcel')->name('export');
            // Route::post('create', 'createData')->name('create');
            // Route::post('{id}/update', 'updateData')->name('update');
            // Route::delete('{id}/delete', 'deleteData')->name('delete');
        });
    });

    Route::prefix('mp-readiness')->name('mp-readiness.')->group(function () {
        Route::controller(MPReadinessController::class)->middleware('can:view_daily_mp_readiness')->group(function () {
            Route::get('/', 'mpIndex')->name('index');
            Route::get('get-data', 'getData')->name('getdata');
            Route::get('getmpoptions', 'getMPOptions')->name('getmpoptions');
            Route::post('{driver_id}/updateDaily', 'updateDaily')->name('update');
            Route::get('export', 'exportExcel')->name('export');
            // Route::post('create', 'createData')->name('create');
            // Route::post('{id}/update', 'updateData')->name('update');
            // Route::delete('{id}/delete', 'deleteData')->name('delete');
        });
    });
});
