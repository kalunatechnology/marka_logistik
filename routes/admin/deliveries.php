<?php

use App\Http\Controllers\Deliveries\Actived\ActivedController;
use App\Http\Controllers\Deliveries\Actived\CarUnit\CarUnitController;
use App\Http\Controllers\Deliveries\Actived\OnroadCalling\OnroadCallingController;
use App\Http\Controllers\Deliveries\DetailDeliveryManagementController;
use App\Http\Controllers\Deliveries\Actived\Loading\LoadingController;
use App\Http\Controllers\Deliveries\Actived\Pool\PoolController;
use App\Http\Controllers\Deliveries\Actived\SopChecks\CheckSopController;
use App\Http\Controllers\Deliveries\Actived\TrailerChecks\TrailerCheckController;
use App\Http\Controllers\Deliveries\Assigned\AssignedController;
use App\Http\Controllers\Deliveries\Assigned\CheckedController as AssignedCheckedController;
use App\Http\Controllers\Deliveries\Completed\CompletedController;
use App\Http\Controllers\Deliveries\DeliveryController;
use App\Http\Controllers\Deliveries\SjkbLoadingController;
use App\Http\Controllers\Deliveries\Unloading\UnloadingController;
use App\Http\Controllers\Deliveries\WACMonitor\WacMonitorController;
use Illuminate\Support\Facades\Route;

Route::prefix('deliveries')->name('deliveries.')->middleware('blueprint.access:bsp_integration')->group(function () {
    Route::get('generate-letter-assigment/{id}', [DeliveryController::class, 'generateLetter'])->name('generate-letter-assigment');
    Route::post('delivery-completed/{id}', [DeliveryController::class, 'deliveryComplated'])->name('completed');
    Route::get('map-delivery-pool/{id}', [DeliveryController::class, 'getAllDeliveryPool'])->name('data-map-delivery-pool');
    Route::post('route-preview', [DeliveryController::class, 'routePreview'])->name('route-preview');
    Route::post('route-optimize', [DeliveryController::class, 'routeOptimize'])->name('route-optimize');
    Route::get('geocode-reverse', [DeliveryController::class, 'reverseGeocode'])->name('geocode-reverse');

    Route::prefix('assigned')->name('assigned.')->middleware('can:view_delivery_assigned')->group(function () {
        Route::controller(AssignedController::class)->group(function () {
            Route::get('/', 'assignedIndex')->name('index');
            Route::get('get-data', 'getData')->name('getdata');
            Route::get('create', 'createIndex')->name('create');
            Route::post('create', 'createData')->name('create.data');
            Route::post('update/{id}', 'updateData')->name('update');
            Route::delete('delete/{id}', 'deleteData')->name('delete');
            Route::get('get-trailer', 'getTrailer')->name('get-trailer');
            Route::get('get-driver', 'getDriver')->name('get-driver');
            Route::get('get-assistant-driver/{driverId}', 'getAssistantDriver')->name('get-assistant-driver');
        });
    });


    Route::prefix('actived')->name('actived.')->middleware('can:view_delivery_on_the_way')->group(function () {
        Route::controller(ActivedController::class)->group(function () {
            Route::get('/', 'activedIndex')->name('index');
            Route::get('get-data', 'getData')->name('getdata');
            Route::delete('delete/{id}', 'deleteData')->name('delete');
            Route::get('get-data/{id}', 'getDataById')->name('getdata-id');
        });
    });

    Route::prefix('completed')->name('completed.')->middleware('can:view_delivery_on_the_way')->group(function () {
        Route::controller(CompletedController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('get-data', 'getData')->name('getdata');
        });
    });

    Route::prefix('sjkb')->name('sjkb-loading.')->middleware('can:view_delivery_sjkb_loading')->group(function () {
        Route::controller(SjkbLoadingController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('get-data', 'getData')->name('getdata');
            Route::get('export-excel', 'exportExcel')->name('export-excel');
        });
    });

    Route::prefix('detail')->name('detail.')->group(function () {
        Route::get('/{id}', [DetailDeliveryManagementController::class, 'detail'])->name('index');
        Route::get('/{id}/assigned-check-driver', [DetailDeliveryManagementController::class, 'checkDriverAssistant'])->middleware('can:view_driver_check_assigned')->name('check-driver-assistant');
        Route::post('/{id}/assigned-check-driver/on-the-way', [AssignedCheckedController::class, 'deliveryOtw'])->name('otw');

        Route::controller(AssignedCheckedController::class)->name('check-driver-assistant.')->middleware('can:view_driver_check_assigned')->group(function () {
            Route::get('/{id}/assigned-check-driver/get-data', 'getData')->name('get-data');
            Route::post('/{id}/assigned-check-driver/create-health-check', 'createHealthData')->name('create.health-check');
            Route::post('/{id}/assigned-check-driver/create-health-check/{delivery_driver_check_id}', 'updateHealthData')->name('update.health-check');
            Route::post('/{id}/assigned-check-driver/create-apd-check/{delivery_driver_check_id}', 'checkApdData')->name('update.apd-check');
        });

        Route::controller(OnroadCallingController::class)->middleware('can:view_delivery_onroad_calling')->name('onroad-calling.')->group(function () {
            Route::get('{id}/onroad-calling', 'onroadIndex')->name('index');
            Route::get('{id}/onroad-calling/get-data', 'getData')->name('get-data');
            Route::post('{id}/onroad-calling/store', 'createData')->name('store');
            Route::post('{id}/onroad-calling/update', 'updateData')->name('update');
            Route::delete('{id}/onroad-calling/delete/', 'deleteData')->name('delete');
        });

        Route::controller(PoolController::class)->middleware('can:view_pool')->name('pool.')->group(function () {
            Route::get('{id}/pools', 'poolIndex')->name('index');
            Route::get('{id}/pools/get-data', 'getData')->name('get-data');
            Route::post('{id}/pools/store', 'store')->name('store');
            Route::post('{id}/pools/{delivery_pool_id}/update', 'update')->name('update');
            Route::delete('{id}/pools/{delivery_pool_id}/delete/', 'delete')->name('delete');
        });

        Route::controller(CarUnitController::class)->middleware('can:view_car_unit')->name('car-unit.')->group(function () {
            Route::get('{id}/car-unit', 'carUnitIndex')->name('index');
            Route::get('{id}/car-unit/get-data', 'getData')->name('get-data');
            Route::post('{id}/car-unit/store', 'store')->name('store');
            Route::post('{id}/car-unit/update', 'update')->name('update');
            Route::delete('{id}/car-unit/delete/', 'delete')->name('delete');

            Route::get('car-unit/car/{car_id}/types', 'getCarTypeOptions')->name('car-type');
            Route::get('car-unit/car/{car_id}/colors', 'getCarColorOptions')->name('car-color');
        });

        Route::controller(WacMonitorController::class)->prefix('{id}/wac-monitor')->name('wac-monitor.')->group(function () {
            Route::middleware('can:view_wac_monitor')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/get-data', 'getData')->name('get-data');
                Route::get('car-unit-check/{delivery_pool_id}/{delivery_check_side_unit_id}', 'detailCarUnitCheck')->name('car-unit-check');
            });

            Route::get('trailer-check/{delivery_trailer_check_id}', 'detailTrailerCheck')->name('trailer-check');
            Route::delete('trailer-check/{delivery_trailer_check_id}', 'deleteTrailerCheck')->name('trailer-check.delete');
        });



        Route::controller(LoadingController::class)->middleware('can:view_loading')->name('loading.')->group(function () {
            Route::get('{id}/loading', 'loadingIndex')->name('index');
            Route::get('{id}/loading/get-data', 'getData')->name('get-data');
            Route::get('{id}/loading/create', 'create')->name('create');
            Route::get('{id}/loading/edit/{ld_id}', 'edit')->name('edit');
            Route::post('{id}/loading/update/{ld_id}', 'update')->name('update');

            Route::post('{id}/loading/store', 'store')->name('store');
            // Route::post('{id}/loading/update', 'update')->name('update');
            Route::delete('{id}/loading/delete/', 'delete')->name('delete');
            Route::get('{id}/loading/exist/getdata', 'getLoadingExistData')->name('loading-exist.getdata');

            Route::get('{id}/loading/print-sjkb/{ld_id}', 'generateLetter')->name('print-sjkb');
        });

        // Deprecated
        Route::controller(UnloadingController::class)->prefix('{delivery_id}/unloading')->middleware('can:view_unloading')->name('unloading.')->group(function () {
            Route::get('/', 'unloadingIndex')->name('index');
            Route::get('get-data', 'getData')->name('get-data');
            Route::get('create/{loading_detail_id}', 'create')->name('create');
            Route::post('store', 'store')->name('store');
        });


        // Deprecated
        Route::controller(TrailerCheckController::class)->prefix('{delivery_id}/trailer-check')->middleware('can:view_loading_trailer_check')->name('trailer-check.')->group(function () {
            Route::get('/loading', 'checkLoading')->name('loading')->middleware('can:view_loading_trailer_check');
            Route::post('/loading', 'storeCheckLoading')->name('loading.store')->middleware('can:view_loading_trailer_check');
        });

        // Deprecated
        Route::controller(TrailerCheckController::class)->prefix('{delivery_id}/unloading-trailer-check')->name('trailer-check.')->group(function () {
            Route::get('/', 'indexCheckUnloading')->name('index.unloading')->middleware('can:view_unloading_trailer_check');
            Route::get('get-data', 'getLoadingDetail')->name('get-data-loading-detail')->middleware('can:view_unloading_trailer_check');
            Route::get('/check/{loading_detail_id}', 'checkUnloading')->name('unloading')->middleware('can:view_unloading_trailer_check');
            Route::post('/check/{loading_detail_id}', 'storeCheckUnloading')->name('unloading.store')->middleware('can:view_unloading_trailer_check');
        });

        // Deprecated
        Route::controller(TrailerCheckController::class)->prefix('{delivery_id}/return-trailer-check')->name('trailer-check.')->group(function () {
            Route::get('/', 'checkReturn')->name('return')->middleware('can:view_kepulangan_trailer_check');
            Route::post('/', 'storeCheckReturn')->name('return.store')->middleware('can:view_kepulangan_trailer_check');
        });

        Route::controller(CheckSopController::class)->prefix('{delivery_id}/sop-check')->middleware('can:view_loading_sop_check')->name('sop-check.')->group(function () {
            Route::get('/loading', 'loadingIndex')->name('loading');
            Route::post('/loading', 'loadingStore')->name('loading.store');
            Route::put('/loading/{delivery_check_sop_id}', 'loadingUpdate')->name('loading.update');
        });

        Route::controller(CheckSopController::class)->prefix('{delivery_id}/sop-check-unloading')->middleware('can:view_unloading_sop_check')->name('sop-check-unloading.')->group(function () {
            Route::get('/', 'unloadingIndex')->name('index');
            Route::get('get-loading-detail', 'getLoadingDetail')->name('get-data-loading-detail');
            Route::get('/check/{loading_detail_id}', 'unloadingCreate')->name('unloading.create');
            Route::post('/check/{loading_detail_id}', 'unloadingStore')->name('unloading.store');
            Route::put('/check/{loading_detail_id}/{delivery_check_sop_id}', 'unloadingUpdate')->name('unloading.update');
        });
    });
});
