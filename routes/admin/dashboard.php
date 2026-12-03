<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::controller(DashboardController::class)->group(function () {
    Route::get('/dashboard', 'index')->name('dashboard.index');
    Route::get('dashboard/monthly-data', 'getMonthlyData')->name('dashboard.monthlydata');
    Route::get('dashboard/tujuan-data', 'getTujuanData')->name('dashboard.tujuandata');
    Route::get('dashboard/driver-count', 'getDriverCount')->name('dashboard.getDriverCount');
    Route::get('dashboard/total-data', 'getTotalData')->name('dashboard.totaldata');
    Route::get('dashboard/expired-trailer', 'getDataExpiredTrailer')->name('dashboard.expiredtrailer');


    Route::prefix('api')->group(function () {
        Route::get('/stnk/expired', 'getStnkExpired')->name('get.stnk.expired');
        Route::get('/stnk/almost-expired', 'getStnkAlmostExpired')->name('get.stnk.almost-expired');

        Route::get('/sim/expired', 'getSimExpired')->name('get.sim.expired');
        Route::get('/sim/almost-expired', 'getSimAlmostExpired')->name('get.sim.almost-expired');

        Route::get('/kir/expired', 'getKirExpired')->name('get.kir.expired');
        Route::get('/kir/almost-expired', 'getKirAlmostExpired')->name('get.kir.almost-expired');

        Route::get('/bpkb/expired', 'getBpkbExpired')->name('get.bpkb.expired');
        Route::get('/bpkb/almost-expired', 'getBpkbAlmostExpired')->name('get.bpkb.almost-expired');

        Route::get('/cc/expired', 'getCCExpired')->name('get.cc.expired');
        Route::get('/cc/almost-expired', 'getCCAlmostExpired')->name('get.cc.almost-expired');
    });

    Route::prefix('dashboard')->group(function () {
        Route::get('stnk', 'stnkEIndex')->name('stnk.expired');
        Route::get('stnk-almost', 'stnkAEIndex')->name('stnk.almost.expired');

        Route::get('sim', 'simEIndex')->name('sim.expired');
        Route::get('sim-almost', 'simAEIndex')->name('sim.almost.expired');

        Route::get('kir', 'kirEIndex')->name('kir.expired');
        Route::get('kir-almost', 'kirAEIndex')->name('kir.almost.expired');

        Route::get('bpkb', 'bpkbEIndex')->name('bpkb.expired');
        Route::get('bpkb-almost', 'bpkbAEIndex')->name('bpkb.almost.expired');

        Route::get('cc', 'ccEIndex')->name('cc.expired');
        Route::get('cc-almost', 'ccAEIndex')->name('cc.almost.expired');
    });
})->middleware('can:view_general_dashboard');
