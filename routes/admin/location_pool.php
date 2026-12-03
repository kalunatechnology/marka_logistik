<?php

use App\Http\Controllers\LocationPool\LocationPoolController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Location Pool Routes
|--------------------------------------------------------------------------
|
| Here is where you can register setting related routes for your application.
|
*/



Route::prefix('location-pool')->name('location-pool.')->middleware('can:view_incident_report_management')->group(function () {
    Route::controller(LocationPoolController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('get-data', 'getData')->name('getdata');
        Route::post('/', 'createData')->name('create');
        Route::put('{id}', 'updateData')->name('update');
        Route::delete('{id}', 'deleteData')->name('delete');
    });
});
