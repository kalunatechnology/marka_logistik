<?php

use App\Http\Controllers\Api\V1\User\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('users')->group(function () {
    Route::controller(UserController::class)->group(function () {
        Route::prefix('coordinator')->group(function () {
            Route::get('/', 'getAllCoordinator');
        });
    });
});
