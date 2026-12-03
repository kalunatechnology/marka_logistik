<?php

use App\Http\Controllers\Cars\CarColorController;
use App\Http\Controllers\Cars\CarController;
use App\Http\Controllers\Cars\CarTypeController;
use App\Http\Controllers\Data\DeliveryDriverCheckController;
use App\Http\Controllers\Data\FailedWACTrailerCheckController;
use App\Http\Controllers\Data\SopCheckDataController;
use App\Http\Controllers\Data\WACTrailerCheckController;
use App\Http\Controllers\Driver\DriverController;
use App\Http\Controllers\Logistics\MasterDataController;
use App\Http\Resources\Data\FailedWACTrailerCheckResource;
use App\Models\CarType;
use Illuminate\Support\Facades\Route;



/*
|--------------------------------------------------------------------------
| Drivers Routes
|--------------------------------------------------------------------------
|
| Here is where you can register setting related routes for your application.
|
*/

Route::prefix('data')->group(function () {

    Route::prefix('delivery-driver-check')->name('delivery-driver-check.')->middleware('can:view_data_apd_health')->group(function () {
        Route::controller(DeliveryDriverCheckController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('get-data', 'getData')->name('getdata');
            Route::get('export', 'exportExcel')->name('export');
            // Route::get('export-excel', 'export')->name('export');
            // Route::post('create', 'createData')->name('create');
            // Route::post('update/{id}', 'updateData')->name('update');
            // Route::delete('delete/{id}', 'deleteData')->name('delete');
        });
    });



    Route::prefix('wac-trailer-check')->name('wac-trailer-check.')->middleware('can:view_data_wac_trailer')->group(function () {
        Route::controller(WACTrailerCheckController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('get-data', 'getData')->name('getdata');
            Route::get('export', 'exportExcel')->name('export');
            // Route::post('create', 'createData')->name('create');
            // Route::post('update/{id}', 'updateData')->name('update');
            // Route::delete('delete/{id}', 'deleteData')->name('delete');
        });
    });

    Route::prefix('sop-check')->name('sop-check.')->middleware('can:view_data_sop_trailer')->group(function () {
        Route::controller(SopCheckDataController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('get-data', 'getData')->name('getdata');
            Route::get('export', 'exportExcel')->name('export');
            // Route::post('create', 'createData')->name('create');
            // Route::post('update/{id}', 'updateData')->name('update');
            // Route::delete('delete/{id}', 'deleteData')->name('delete');
        });
    });

    Route::prefix('failed-wac-trailer-check')->name('failed-wac-trailer-check.')->middleware('can:view_data_failed_wac')->group(function () {
        Route::controller(FailedWACTrailerCheckController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('get-data', 'getData')->name('getdata');
            Route::get('export', 'exportExcel')->name('export');
        });
    });

    Route::controller(MasterDataController::class)->group(function () {
        Route::get('/pelanggan', 'pelanggan')->name('data.pelanggan');
        Route::post('/pelanggan', 'storePelanggan')->name('data.pelanggan.store');
        Route::delete('/pelanggan/{id}', 'destroyPelanggan')->name('data.pelanggan.destroy');
        Route::get('/muatan', 'muatan')->name('data.muatan');
        Route::post('/muatan', 'storeMuatan')->name('data.muatan.store');
        Route::delete('/muatan/{id}', 'destroyMuatan')->name('data.muatan.destroy');
    });
});
