<?php

use App\Http\Controllers\OnroadCallingStep\OnroadCallingStepController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Drivers Routes
|--------------------------------------------------------------------------
|
| Here is where you can register setting related routes for your application.
|
*/



Route::prefix('onroads')->name('onroads.')->middleware('blueprint.access:bsp_integration')->group(function () {
    Route::controller(OnroadCallingStepController::class)->middleware('can:view_onroad_calling_steps')->group(function () {
        Route::get('/', 'onroadIndex')->name('index');
        Route::get('get-data', 'getData')->name('getdata');
        Route::post('create', 'createData')->name('create');
        Route::post('update/{id}', 'updateData')->name('update');
        Route::delete('delete/{id}', 'deleteData')->name('delete');
    });
});
