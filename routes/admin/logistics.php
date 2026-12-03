<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Logistics\ArmadaController;
use App\Http\Controllers\Logistics\MobilController;
use App\Http\Controllers\Logistics\MasterDataController;
use App\Http\Controllers\Logistics\DriverController;
use App\Http\Controllers\Logistics\PengirimanController;
use App\Http\Controllers\Logistics\AbnormalController;
use App\Http\Controllers\Logistics\ReadinessController;
use App\Http\Controllers\Logistics\PoolController;
use App\Http\Controllers\Logistics\CheckpointController;

// 1. Armada
Route::controller(ArmadaController::class)->prefix('armada')->name('armada.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::delete('/{id}', 'destroy')->name('destroy');
    Route::get('/tipe', 'tipe')->name('tipe');
});

// 2. Mobil
Route::controller(MobilController::class)->prefix('mobil')->name('mobil.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::delete('/{id}', 'destroy')->name('destroy');
    Route::get('/servis', 'servis')->name('servis');
});

// 3. Data Master (Pelanggan & Muatan)
Route::controller(MasterDataController::class)->prefix('data')->name('data.')->group(function () {
    Route::get('/pelanggan', 'pelanggan')->name('pelanggan');
    Route::post('/pelanggan', 'storePelanggan')->name('pelanggan.store');
    Route::delete('/pelanggan/{id}', 'destroyPelanggan')->name('pelanggan.destroy');
    Route::get('/muatan', 'muatan')->name('muatan');
    Route::post('/muatan', 'storeMuatan')->name('muatan.store');
    Route::delete('/muatan/{id}', 'destroyMuatan')->name('muatan.destroy');
});

// 4. Driver
Route::controller(DriverController::class)->prefix('driver')->name('driver.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::delete('/{id}', 'destroy')->name('destroy');
});

// 5. Pengiriman
Route::controller(PengirimanController::class)->prefix('pengiriman')->name('pengiriman.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::get('/tracking/{resi?}', 'tracking')->name('tracking');
    Route::post('/tracking/{resi}/checkpoint', 'addCheckpoint')->name('checkpoint');
});

// 6. Abnormal
Route::controller(AbnormalController::class)->prefix('abnormal')->name('abnormal.')->group(function () {
    Route::get('/', 'index')->name('index');
});

// 7. Readiness
Route::controller(ReadinessController::class)->prefix('readiness')->name('readiness.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/status', 'status')->name('status');
});

// 8. Data Lokasi Pool
Route::controller(PoolController::class)->prefix('lokasi-pool')->name('pool.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::delete('/{id}', 'destroy')->name('destroy');
});

// 9. Data Lokasi Check Point
Route::controller(CheckpointController::class)->prefix('lokasi-checkpoint')->name('checkpoint.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::delete('/{id}', 'destroy')->name('destroy');
});

