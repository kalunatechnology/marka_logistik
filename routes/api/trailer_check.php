<?php

use App\Http\Controllers\Api\V1\TrailerChecks\TrailerCheckController;
use Illuminate\Support\Facades\Route;

Route::prefix('trailer-checks')->group(function () {
    Route::controller(TrailerCheckController::class)->group(function () {
        Route::get('/get-question-check', 'getQuestionCheck');
        Route::post('/checked', 'checked')->middleware(['JwtMiddleware']);
        Route::post('/finish-checked/{delivery_id}/{pool_id}', 'finishChecked')->middleware(['JwtMiddleware']);
    });
});
