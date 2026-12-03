<?php

use App\Http\Controllers\Api\V1\Delivery\DeliveryController;
use Illuminate\Support\Facades\Route;

Route::prefix('deliveries')->group(function () {
    Route::controller(DeliveryController::class)->group(function () {
        Route::get('/get-data', 'getData');
        Route::get('/get-pools/{deliveryId}', 'getDeliveryPool');
        Route::get('/get-pool-detail/{poolId}', 'getPoolDetail');
        Route::post('/picture-operator/{deliveryId}', 'createPicturePhotoOperator');
        Route::post('/{deliveryId}/pools/{poolId}/check-in', 'checkInPool');
        Route::post('/{deliveryId}/pools/{poolId}/check-out', 'checkOutPool');
        Route::post('/{deliveryId}/location-ping', 'locationPing');
        Route::post('/{deliveryId}/unloading-pod/{loadingDetailId}', 'unloadingPod');
    });
});
