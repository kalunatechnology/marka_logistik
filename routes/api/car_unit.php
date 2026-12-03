<?php

use App\Http\Controllers\Api\V1\CarUnit\CarUnitController;
use App\Http\Controllers\Api\V1\CarUnitCheck\CarUnitCheckController;
use Illuminate\Support\Facades\Route;

Route::prefix('car-unit-check')->group(function () {
    Route::controller(CarUnitCheckController::class)->group(function () {
        Route::get('/get-question-check/{delivery_id}', 'getQuestionCheck');
        Route::post('{delivery_id}', 'createData');
    });
});


Route::prefix('car-unit')->group(function () {
    Route::controller(CarUnitController::class)->group(function () {
        Route::get('/{loading_detail_id}', 'getCarUnitBySkjb');
    });
});
