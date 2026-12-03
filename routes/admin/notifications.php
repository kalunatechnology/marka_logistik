<?php

use App\Http\Controllers\Dashboard\NotificationController;
use Illuminate\Support\Facades\Route;

Route::controller(NotificationController::class)->name('notification.')->prefix('dashboard/notification')->group(function () {
    Route::get('stnk', 'stnkIndex')->name('stnk');
    Route::get('stnk-getdata', 'getExpiredStnk')->name('stnk.getdata');

    Route::get('sim', 'simIndex')->name('sim');
    Route::get('sim-getdata', 'getExpiredSim')->name('sim.getdata');

    Route::get('kir', 'kirIndex')->name('kir');
    Route::get('kir-getdata', 'getExpiredKir')->name('kir.getdata');

    Route::get('bpkb', 'bpkbIndex')->name('bpkb');
    Route::get('bpkb-getdata', 'getExpiredBpkb')->name('bpkb.getdata');

    Route::get('cc', 'ccIndex')->name('cc');
    Route::get('cc-getdata', 'getExpiredCC')->name('cc.getdata');

    Route::get('general-checkup', 'generalCheckupIndex')->name('general-checkup');
    Route::get('general-checkup-getdata', 'getGeneralCheckup')->name('general-checkup.getdata');

    Route::get('abnormal', 'abnormalIndex')->name('abnormal');
    Route::get('abnormal-getdata', 'getAbnormal')->name('abnormal.getdata');
});
