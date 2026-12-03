<?php

use App\Http\Controllers\Profile\ProfileController;
use Illuminate\Support\Facades\Route;




Route::prefix('profiles')->name('profiles.')->group(function () {
    Route::controller(ProfileController::class)->group(function () {
        Route::get('/', 'profileIndex')->name('index');
        Route::get('get-data', 'getData')->name('get-data');
        Route::post('/update-password', 'updatePassword')->name('update-password');
        Route::post('/update-profile', 'updateProfile')->name('update-profile');
    });
});
