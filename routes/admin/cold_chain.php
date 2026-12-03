<?php

use App\Http\Controllers\ColdChain\ColdChainCommandCenterController;
use App\Http\Controllers\ColdChain\ColdChainController;
use App\Http\Controllers\ColdChain\ColdChainTraceabilityController;
use Illuminate\Support\Facades\Route;

Route::middleware('blueprint.access:blueprint:APP_COLD_CHAIN_FOOD')
    ->prefix('cold-chain')
    ->name('cold-chain.')
    ->group(function () {
        Route::get('/chambers', [ColdChainController::class, 'chambers'])->name('chambers');
        Route::post('/chambers/{id}/record-temp', [ColdChainController::class, 'recordChamberTemp'])->name('chambers.record-temp');
        Route::get('/inventory-fefo', [ColdChainController::class, 'inventoryFefo'])->name('inventory-fefo');
        Route::get('/reefer-assets', [ColdChainController::class, 'reeferAssets'])->name('reefer-assets');
        Route::post('/fefo/suggest', [ColdChainController::class, 'suggestFefo'])->name('fefo.suggest');
        Route::post('/orders/{orderId}/allocate', [ColdChainController::class, 'allocateOrder'])->name('orders.allocate');
        Route::post('/shipments/{orderId}/legs', [ColdChainController::class, 'planLegs'])->name('shipments.plan-legs');
        Route::post('/legs/{legId}/start-handoff', [ColdChainController::class, 'startLegHandoff'])->name('legs.start-handoff');
        Route::post('/legs/{legId}/complete-handoff', [ColdChainController::class, 'completeLegHandoff'])->name('legs.complete-handoff');

        // Fase C: Lot Traceability, Recall Radar & CAPA Disposition
        Route::get('/traceability', [ColdChainTraceabilityController::class, 'index'])->name('traceability');
        Route::get('/traceability/search', [ColdChainTraceabilityController::class, 'search'])->name('traceability.search');
        Route::post('/recalls', [ColdChainTraceabilityController::class, 'initiateRecall'])->name('recalls.initiate');
        Route::post('/shipments/{orderId}/capa-disposition', [ColdChainTraceabilityController::class, 'recordDisposition'])->name('shipments.capa-disposition');

        // Fase D: 24/7 Thermal Command Center & Customer Live Audit Portal
        Route::get('/command-center', [ColdChainCommandCenterController::class, 'index'])->name('command-center');
        Route::get('/command-center/feed', [ColdChainCommandCenterController::class, 'liveFeed'])->name('command-center.feed');
        Route::post('/shipments/{orderId}/publish-audit-link', [ColdChainCommandCenterController::class, 'publishAuditLink'])->name('shipments.publish-audit-link');
    });
