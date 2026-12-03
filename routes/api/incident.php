<?php

use App\Http\Controllers\Api\V1\Delivery\DeliveryController;
use App\Http\Controllers\Api\V1\IncidentReport\IncidentReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('incident-reports')->group(function () {
    Route::controller(IncidentReportController::class)->group(function () {
        Route::get('', 'getDataByUserId');
        Route::get('/{id}', 'getDataById');
        Route::post('', 'create');
        Route::post('update/{id}', 'update');
        Route::delete('/{id}', 'delete');
    });
});
