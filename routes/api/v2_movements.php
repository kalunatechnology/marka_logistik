<?php

use App\Http\Controllers\Api\V2\ColdChainIoTController;
use App\Http\Controllers\Api\V2\MovementApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v2')->name('api.v2.')->middleware(['throttle:120,1'])->group(function () {
    Route::middleware(['JwtMiddleware'])->group(function () {
        Route::get('/context', [MovementApiController::class, 'context'])->name('context');
        Route::get('/movements', [MovementApiController::class, 'index'])->name('movements.index');
        Route::get('/movements/{id}', [MovementApiController::class, 'show'])->name('movements.show');
        Route::post('/movements/{id}/checkpoint', [MovementApiController::class, 'checkpoint'])->name('movements.checkpoint');
        Route::post('/movements/{id}/epod', [MovementApiController::class, 'epod'])->name('movements.epod');
        Route::post('/movements/{id}/ocr-expenses', [MovementApiController::class, 'ocrExpenses'])->name('movements.ocr-expenses');
    });

    // Supports dual auth: JWT Driver App OR X-IoT-Token (High throughput sensor rate limit: 300/min)
    Route::post('/cold-chain/telemetry', [ColdChainIoTController::class, 'record'])
        ->middleware(['throttle:300,1'])
        ->name('cold-chain.telemetry');
});
