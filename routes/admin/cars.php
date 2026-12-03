<?php

use App\Http\Controllers\Cars\CarColorController;
use App\Http\Controllers\Cars\CarController;
use App\Http\Controllers\Cars\CarTypeController;
use Illuminate\Support\Facades\Route;

Route::middleware('blueprint.access:bsp_integration')->group(function () {
    Route::prefix('cars')->name('cars.')->group(function () {
        Route::controller(CarController::class)->group(function () {
            Route::get('/', 'carIndex')->name('index');
            Route::get('get-data', 'getData')->name('getdata');
            Route::post('create', 'createData')->name('create');
            Route::post('update/{id}', 'updateData')->name('update');
            Route::delete('delete/{id}', 'deleteData')->name('delete');
        });
    });

    Route::prefix('cars/type')->name('cars-type.')->group(function () {
        Route::controller(CarTypeController::class)->group(function () {
            Route::get('/', 'carTypeIndex')->name('index');
            Route::get('get-data', 'getData')->name('getdata');
            Route::post('create', 'createData')->name('create');
            Route::post('update/{id}', 'updateData')->name('update');
            Route::delete('delete/{id}', 'deleteData')->name('delete');
        });
    });

    Route::prefix('cars/color')->name('cars-color.')->group(function () {
        Route::controller(CarColorController::class)->group(function () {
            Route::get('/', 'carColorIndex')->name('index');
            Route::get('getCarTypeOptions/{id}', 'getCarTypeOptions')->name('getCarTypeOptions');
            Route::get('get-data', 'getData')->name('getdata');
            Route::post('create', 'createData')->name('create');
            Route::post('update/{id}', 'updateData')->name('update');
            Route::delete('delete/{id}', 'deleteData')->name('delete');
        });
    });
});
