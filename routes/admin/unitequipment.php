<?php

use App\Http\Controllers\UnitEquipment\CarUnitEquipmentController;
use Illuminate\Support\Facades\Route;




Route::prefix('unitequipment')->name('unitequipment.')->middleware('can:view_car_unit_equipment')->group(function () {
    Route::controller(CarUnitEquipmentController::class)->group(function () {
        Route::get('/', 'carUnitEquipmentIndex')->name('index');
        Route::get('get-data', 'getData')->name('getdata');
        Route::post('create', 'createData')->name('create.data');
        Route::post('update/{id}', 'updateData')->name('update');
        Route::delete('delete/{id}', 'deleteData')->name('delete');
    });
});
