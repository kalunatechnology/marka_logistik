<?php

use App\Http\Controllers\Driver\DriverController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Drivers Routes
|--------------------------------------------------------------------------
|
| Here is where you can register setting related routes for your application.
|
*/



Route::prefix('drivers')->name('drivers.')->middleware('blueprint.access:fleet')->group(function () {
    Route::controller(DriverController::class)->middleware('can:view_driver_management')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('get-data', 'getData')->name('getdata');
        Route::get('create', 'create')->name('create');
        Route::post('create', 'createData')->name('create.data');
        Route::get('/{id}', 'edit')->name('edit');
        Route::post('update/{id}', 'updateData')->name('update');
        Route::delete('delete/{id}', 'deleteData')->name('delete');
    });
});
