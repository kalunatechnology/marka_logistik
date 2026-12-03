<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Users\UserManagementController;

Route::prefix('users')->name('users.')->group(function () {

    Route::controller(UserManagementController::class)->middleware('can:view_user_management_systems')->group(function () {
        Route::get('/', 'userIndex')->name('index');
        Route::get('get-data', 'getData')->name('getdata');
        Route::post('create', 'createData')->name('create');
        Route::post('{id}/update', 'updateData')->name('update');
        Route::delete('{id}/delete', 'deleteData')->name('delete');
    });

    /*
        Deprecated, but dont delete yet
    */
    // Route::prefix('admin')->name('admin.')->middleware('can:view_user_management_systems_admin')->group(function () {
    //     Route::controller(AdminController::class)->group(function () {
    //         Route::get('/', 'adminIndex')->name('index');
    //         Route::get('get-data', 'getData')->name('getdata');
    //         Route::post('create', 'createData')->name('create');
    //         Route::post('{id}/update', 'updateData')->name('update');
    //         Route::delete('{id}/delete', 'deleteData')->name('delete');
    //     });
    // });

    // Route::prefix('coordinator')->name('coordinator.')->middleware('can:view_user_management_systems_coordinator')->group(function () {
    //     Route::controller(CoordinatorController::class)->group(function () {
    //         Route::get('/', 'coordinatorIndex')->name('index');
    //         Route::get('get-data', 'getData')->name('getdata');
    //         Route::post('create', 'createData')->name('create');
    //         Route::post('{id}/update', 'updateData')->name('update');
    //         Route::delete('{id}/delete', 'deleteData')->name('delete');
    //     });
    // });
});
