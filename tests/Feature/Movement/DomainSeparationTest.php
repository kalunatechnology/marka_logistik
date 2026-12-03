<?php

namespace Tests\Feature\Movement;

use App\Models\Movement\ColdChainShipment;
use App\Models\Movement\MovementException;
use App\Models\Movement\MovementOcrSettlement;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementProfile;
use App\Models\User;
use App\Services\Movement\ColdChainTelemetryService;
use App\Services\Movement\CustodyHandoffService;
use App\Services\Movement\ExceptionEscalationService;
use App\Services\Movement\MovementWorkflowService;
use App\Services\Movement\OcrSettlementService;
use App\Services\Movement\ReconciliationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use InvalidArgumentException;
use Tests\TestCase;

class DomainSeparationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CompanyAppBlueprintSeeder::class);
        $this->seed(\Database\Seeders\MovementProfileSeeder::class);
        $this->seed(\Database\Seeders\MultiCompanySeeder::class);
    }

    public function test_3pl_company_cannot_create_cold_chain_order(): void
    {
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $this->actingAs($mrkAdmin, 'web');

        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();

        $res = $this->postJson('/admin/movements/store', [
            'movement_profile_id' => $coldProfile->id,
            'origin_label' => 'Depo Priok',
            'destination_label' => 'DC Cikarang',
            'items' => [
                [
                    'item_code' => 'COLD-001',
                    'item_name' => 'Frozen Beef',
                    'uom' => 'KG',
                    'planned_qty' => 25,
                ],
            ],
        ]);

        $res->assertStatus(422);
    }

    public function test_warehouse_company_cannot_access_cold_chain_telemetry_endpoint(): void
    {
        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();
        $this->actingAs($smaAdmin, 'web');

        $whOrder = MovementOrder::where('movement_number', 'STO-SMA-202611-001')->firstOrFail();

        $res = $this->postJson("/admin/movements/{$whOrder->id}/telemetry", [
            'sensor_id' => 'SENS-01',
            'temperature_c' => -18.0,
        ]);

        $this->assertTrue(in_array($res->status(), [403, 422], true));
    }

    public function test_cold_chain_syncs_dedicated_table_and_enforces_strict_gates(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();
        $workflow = app(MovementWorkflowService::class);
        $telemetry = app(ColdChainTelemetryService::class);
        $escalation = app(ExceptionEscalationService::class);
        $handoff = app(CustodyHandoffService::class);
        $reconciler = app(ReconciliationService::class);

        $order = $workflow->createOrder([
            'movement_profile_id' => $coldProfile->id,
            'origin_label' => 'Cold Storage Marunda',
            'destination_label' => 'Central Kitchen Bandung',
            'domain_attributes' => ['min_temp_c' => -22, 'max_temp_c' => -15],
            'items' => [
                [
                    'item_type' => 'BATCH',
                    'item_code' => 'CC-SEP-01',
                    'item_name' => 'Salmon Beku',
                    'uom' => 'KG',
                    'planned_qty' => 40,
                    'batch_lot_number' => 'LOT-SEP-01',
                    'expired_at' => now()->addDays(20)->format('Y-m-d'),
                ],
            ],
        ]);

        $this->assertEquals('COLD_CHAIN_FOOD', $order->domain_category);
        $this->assertNotNull($order->coldChainShipment);
        $this->assertFalse($order->coldChainShipment->pre_cooling_passed);

        // IN_TRANSIT log does NOT pass pre-cooling gate
        $telemetry->record($order->fresh(), [
            'sensor_id' => 'IOT-01',
            'reading_stage' => 'IN_TRANSIT',
            'temperature_c' => -18.5,
            'door_open' => false,
        ]);

        try {
            $workflow->transitionLifecycle($order->fresh(), 'DISPATCHED');
            $this->fail('Expected InvalidArgumentException when pre_cooling_passed is false');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('PRE_COOLING', $e->getMessage());
        }

        // Valid PRE_COOLING log syncs cold_chain_shipments and unlocks DISPATCHED
        $telemetry->record($order->fresh(), [
            'sensor_id' => 'IOT-01',
            'reading_stage' => 'PRE_COOLING',
            'temperature_c' => -18.8,
            'door_open' => false,
        ]);

        $coldShipment = ColdChainShipment::where('movement_order_id', $order->id)->firstOrFail();
        $this->assertTrue($coldShipment->pre_cooling_passed);

        $workflow->transitionLifecycle($order->fresh(), 'DISPATCHED');

        // Excursion -> IN_PROGRESS must block COMPLETED
        $telemetry->record($order->fresh(), [
            'sensor_id' => 'IOT-01',
            'reading_stage' => 'IN_TRANSIT',
            'temperature_c' => -4.0,
            'door_open' => false,
        ]);
        $ex = MovementException::where('movement_order_id', $order->id)
            ->where('exception_type', 'TEMP_EXCURSION')
            ->firstOrFail();
        $escalation->recordIntervention($ex, 'Periksa kompresor');

        try {
            $workflow->transitionLifecycle($order->fresh(), 'COMPLETED');
            $this->fail('Expected InvalidArgumentException while TEMP_EXCURSION is IN_PROGRESS');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('RESOLVED', $e->getMessage());
        }

        $escalation->resolve($ex->fresh(), 'Kompresor normal');
        $workflow->transitionLifecycle($order->fresh(), 'ARRIVED');

        // Handoff with delivery_temp_c updates cold_chain_shipments WITHOUT false-positive DOOR_OPEN_ALERT
        $handoff->handoff($order->fresh(), [
            'handoff_type' => 'EPOD',
            'to_custodian_name' => 'Chef QC',
            'delivery_temp_c' => -17.9,
            'seal_intact' => true,
        ]);

        $this->assertDatabaseMissing('movement_exceptions', [
            'movement_order_id' => $order->id,
            'exception_type' => 'DOOR_OPEN_ALERT',
        ]);

        $coldShipment->refresh();
        $this->assertEquals(-17.9, (float) $coldShipment->delivery_temp_c);
        $this->assertTrue($coldShipment->seal_intact);

        $item = $order->items->first();
        $reconciler->reconcile($order->fresh(), [[
            'item_id' => $item->id,
            'dispatched_qty' => 40,
            'received_good_qty' => 40,
            'received_damaged_qty' => 0,
            'shortage_qty' => 0,
            'remaining_transit_qty' => 0,
        ]]);

        $completed = $workflow->transitionLifecycle($order->fresh(), 'COMPLETED');
        $this->assertEquals('COMPLETED', $completed->lifecycle_status);
    }

    public function test_ocr_settlement_enforces_pod_cashier_and_ar_hard_locks(): void
    {
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $this->actingAs($mrkAdmin, 'web');

        $workflow = app(MovementWorkflowService::class);
        $ocrService = app(OcrSettlementService::class);
        $handoff = app(CustodyHandoffService::class);

        $profile = MovementProfile::where('code', 'YARD_MOVEMENT')->firstOrFail();
        $order = $workflow->createOrder([
            'movement_profile_id' => $profile->id,
            'source_doc_type' => 'SPM',
            'source_doc_number' => 'SPM-OCR-2026-99',
            'origin_label' => 'Depo Priok',
            'destination_label' => 'DC Cikarang',
            'budget_cost_idr' => 1500000,
            'items' => [
                [
                    'item_type' => 'CONTAINER',
                    'item_code' => 'CONT-99',
                    'item_name' => 'Container 40ft',
                    'uom' => 'CONT',
                    'planned_qty' => 1,
                ],
            ],
        ]);

        $ocr = MovementOcrSettlement::where('movement_order_id', $order->id)->firstOrFail();
        $this->assertEquals('DRAFT', $ocr->status);

        $ocr = $ocrService->submitActualCosts($order, [
            'actual_fuel_idr' => 800000,
            'actual_toll_idr' => 250000,
            'actual_other_idr' => 100000,
        ]);
        $this->assertEquals('SUBMITTED', $ocr->status);
        $this->assertEquals(1150000.0, (float) $ocr->total_actual_cost_idr);

        // Cashier verify must fail before POD is verified
        try {
            $ocrService->verifyByCashier($ocr->fresh('order'));
            $this->fail('Expected InvalidArgumentException before POD verification');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('POD/e-POD', $e->getMessage());
        }

        // AR approve must fail before CASHIER_VERIFIED
        try {
            $ocrService->approveByArAndInvoice($ocr->fresh(), 'INV-2026-001');
            $this->fail('Expected InvalidArgumentException before CASHIER_VERIFIED');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('CASHIER_VERIFIED', $e->getMessage());
        }

        // Complete EPOD handoff -> cashier verify -> AR approve & invoice
        $handoff->handoff($order->fresh(), [
            'handoff_type' => 'EPOD',
            'to_custodian_name' => 'Gate Cikarang',
        ]);

        $verified = $ocrService->verifyByCashier($ocr->fresh('order'));
        $this->assertEquals('CASHIER_VERIFIED', $verified->status);

        $invoiced = $ocrService->approveByArAndInvoice($verified, 'INV-2026-001');
        $this->assertEquals('INVOICED', $invoiced->status);
        $this->assertEquals('INV-2026-001', $invoiced->invoice_number);
        $this->assertDatabaseHas('movement_outbox_events', [
            'movement_order_id' => $order->id,
            'event_type' => 'movement.ocr_invoiced',
            'target_erp_module' => 'Finance AR',
        ]);
    }

    public function test_bsp_integration_routes_isolated_by_has_bsp_integration_flag(): void
    {
        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();
        $this->actingAs($smaAdmin, 'web');

        $resSma = $this->get('/admin/cars');
        $resSma->assertStatus(403);

        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $resFood = $this->get('/admin/readiness/cc-readiness');
        $resFood->assertStatus(403);

        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $this->actingAs($mrkAdmin, 'web');

        $resMrk = $this->get('/admin/cars');
        $this->assertNotEquals(403, $resMrk->status());
    }
}
