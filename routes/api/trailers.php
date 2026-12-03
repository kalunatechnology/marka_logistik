<?php

use App\Http\Controllers\Api\V1\Trailers\TrailerController;
use Illuminate\Support\Facades\Route;

Route::prefix('trailers')->group(function () {
    Route::controller(TrailerController::class)->group(function () {
        Route::get('/', 'index');
    });
});
