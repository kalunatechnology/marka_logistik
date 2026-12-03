<?php

namespace Tests\Feature\Movement;

use App\Models\Company;
use App\Models\Delivery;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementProfile;
use App\Models\User;
use App\Services\Company\CompanyExperienceResolver;
use App\Services\Deliveries\TrackingEventService;
use App\Services\Movement\ColdChainTelemetryService;
use App\Services\Movement\CustodyHandoffService;
use App\Services\Movement\DispositionService;
use App\Services\Movement\MovementWorkflowService;
use App\Services\Movement\ReconciliationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Tests\TestCase;

class MultiApplicationMovementTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CompanyAppBlueprintSeeder::class);
        $this->seed(\Database\Seeders\MovementProfileSeeder::class);
        $this->seed(\Database\Seeders\MultiCompanySeeder::class);
    }

    /** Test 1: Multi-Application Experience per Company Classification */
    /** Test 1: Exactly 3 Core Blueprints & Multi-Application Experience */
    public function test_multi_application_experience_differs_by_company_classification(): void
    {
        $codes = \App\Models\Movement\CompanyAppBlueprint::orderBy('id')->pluck('code')->toArray();
        $this->assertCount(3, $codes);
        $this->assertEqualsCanonicalizing(
            ['APP_3PL_UNIVERSAL', 'APP_WAREHOUSE_DIST', 'APP_COLD_CHAIN_FOOD'],
            $codes
        );

        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();

        // 1. Universal 3PL Experience (MRK)
        Auth::guard('web')->setUser($mrkAdmin);
        $mrkExp = CompanyExperienceResolver::resolveForCurrentContext();
        $mrkProfiles = CompanyExperienceResolver::availableMovementProfilesForCurrentContext()->pluck('code')->toArray();

        $this->assertEquals('APP_3PL_UNIVERSAL', $mrkExp['blueprint_code']);
        $this->assertEquals('MovementControlTowerDashboard', $mrkExp['default_dashboard_component']);
        $this->assertFalse($mrkExp['uses_legacy_car_carrier_ui']);
        $this->assertTrue($mrkExp['uses_fleet_management']);
        $this->assertContains('YARD_MOVEMENT', $mrkProfiles);
        $this->assertCount(6, $mrkExp['kpi_widgets']);

        // 2. Warehouse & Retail Distribution Experience (SMA)
        Auth::guard('web')->setUser($smaAdmin);
        $smaExp = CompanyExperienceResolver::resolveForCurrentContext();
        $smaProfiles = CompanyExperienceResolver::availableMovementProfilesForCurrentContext()->pluck('code')->toArray();

        $this->assertEquals('APP_WAREHOUSE_DIST', $smaExp['blueprint_code']);
        $this->assertEquals('WarehouseDistDashboard', $smaExp['default_dashboard_component']);
        $this->assertFalse($smaExp['uses_legacy_car_carrier_ui']);
        $this->assertTrue($smaExp['uses_fleet_management']);
        $this->assertContains('INTER_WAREHOUSE_TRANSFER', $smaProfiles);
        $this->assertCount(6, $smaExp['kpi_widgets']);

        // 3. Cold Chain & Food Distribution Experience (FOOD)
        Auth::guard('web')->setUser($foodAdmin);
        $foodExp = CompanyExperienceResolver::resolveForCurrentContext();
        $foodProfiles = CompanyExperienceResolver::availableMovementProfilesForCurrentContext()->pluck('code')->toArray();

        $this->assertEquals('APP_COLD_CHAIN_FOOD', $foodExp['blueprint_code']);
        $this->assertEquals('ColdChainDashboard', $foodExp['default_dashboard_component']);
        $this->assertFalse($foodExp['uses_legacy_car_carrier_ui']);
        $this->assertTrue($foodExp['uses_fleet_management']);
        $this->assertContains('COLD_CHAIN_FOOD_TRANSFER', $foodProfiles);
        $this->assertCount(6, $foodExp['kpi_widgets']);
    }

    /** Test 2: Validation Rejects Removed Blueprints & 3PL SPM Movement Works */
    public function test_rejects_removed_blueprints_and_runs_3pl_universal_order(): void
    {
        $superAdmin = User::where('user_scope', User::SCOPE_BEYOND_COMPANY)->firstOrFail();
        $this->actingAs($superAdmin, 'web');

        $res = $this->postJson('/admin/companies/store', [
            'name' => 'PT Uji Coba Ditolak',
            'code' => 'REJECT01',
            'app_blueprint_code' => 'APP_CORPORATE_ASSET',
        ]);
        $res->assertStatus(422);

        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        Auth::guard('web')->setUser($mrkAdmin);

        $workflow = app(MovementWorkflowService::class);
        $profile = MovementProfile::where('code', 'YARD_MOVEMENT')->firstOrFail();
        $order = $workflow->createOrder([
            'movement_profile_id' => $profile->id,
            'source_doc_type' => 'SPM',
            'source_doc_number' => 'SPM-TEST-3PL-01',
            'origin_label' => 'Depo Kontainer Tanjung Priok',
            'destination_label' => 'DC Cikarang',
            'sender_name' => 'Admin PT Marka Logistik',
            'recipient_name' => 'Gate Cikarang',
            'items' => [
                [
                    'item_type' => 'CONTAINER',
                    'item_code' => 'MRKU-100200-1',
                    'item_name' => 'Kontainer 40ft',
                    'uom' => 'CONT',
                    'planned_qty' => 1,
                ],
            ],
        ]);

        $workflow->transitionLifecycle($order, 'DISPATCHED');
        $workflow->transitionLifecycle($order, 'ARRIVED');
        $completed = $workflow->transitionLifecycle($order->fresh(), 'COMPLETED');

        $this->assertEquals('COMPLETED', $completed->lifecycle_status);
        $this->assertEquals('SPM', $completed->source_doc_type);
    }

    /** Test 3: 3-Event Stock Reconciliation & Auto Exception on Discrepancy */
    public function test_three_event_stock_reconciliation_validates_conservation_and_raises_exception(): void
    {
        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();
        Auth::guard('web')->setUser($smaAdmin);

        $workflow = app(MovementWorkflowService::class);
        $reconciler = app(ReconciliationService::class);

        $profile = MovementProfile::where('code', 'INTER_WAREHOUSE_TRANSFER')->firstOrFail();
        $order = $workflow->createOrder([
            'movement_profile_id' => $profile->id,
            'origin_label' => 'DC Cikarang',
            'destination_label' => 'Hub Surabaya',
            'items' => [
                [
                    'item_code' => 'SKU-WATER-01',
                    'item_name' => 'Air Mineral 600ml',
                    'uom' => 'CARTON',
                    'planned_qty' => 100,
                ],
            ],
        ]);

        $item = $order->items->first();

        // Conservation mismatch must throw InvalidArgumentException
        try {
            $reconciler->reconcile($order, [[
                'item_id' => $item->id,
                'dispatched_qty' => 100,
                'received_good_qty' => 90,
                'received_damaged_qty' => 0,
                'shortage_qty' => 0,
                'remaining_transit_qty' => 0,
            ]]);
            $this->fail('Expected InvalidArgumentException for broken conservation');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Konservasi kuantitas gagal', $e->getMessage());
        }

        // Valid conservation with damage + shortage triggers MovementException automatically
        $reconciled = $reconciler->reconcile($order, [[
            'item_id' => $item->id,
            'dispatched_qty' => 100,
            'received_good_qty' => 92,
            'received_damaged_qty' => 5,
            'shortage_qty' => 3,
            'remaining_transit_qty' => 0,
        ]]);

        $this->assertEquals('RECONCILED', $reconciled->lifecycle_status);
        $this->assertEquals('DAMAGED', $reconciled->condition_status);
        $this->assertEquals('DISCREPANCY', $reconciled->resolution_status);
        $this->assertDatabaseHas('movement_exceptions', [
            'movement_order_id' => $order->id,
            'exception_type' => 'SHORTAGE',
        ]);
        $this->assertDatabaseHas('movement_exceptions', [
            'movement_order_id' => $order->id,
            'exception_type' => 'DAMAGE',
        ]);
    }

    /** Test 4: Cold Chain Temperature Excursion Detection */
    public function test_cold_chain_excursion_triggers_critical_exception(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        Auth::guard('web')->setUser($foodAdmin);

        $workflow = app(MovementWorkflowService::class);
        $telemetry = app(ColdChainTelemetryService::class);

        $profile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();
        $order = $workflow->createOrder([
            'movement_profile_id' => $profile->id,
            'origin_label' => 'Cold Storage Marunda',
            'destination_label' => 'Central Kitchen Bandung',
            'domain_attributes' => ['min_temp_c' => -22, 'max_temp_c' => -15],
            'items' => [
                [
                    'item_code' => 'BEEF-01',
                    'item_name' => 'Frozen Beef',
                    'uom' => 'KG',
                    'planned_qty' => 200,
                ],
            ],
        ]);

        // Breach max_temp_c (-15°C) with -8.5°C
        $log = $telemetry->record($order, [
            'sensor_id' => 'IOT-REEFER-99',
            'temperature_c' => -8.5,
            'humidity_pct' => 70,
            'door_open' => true,
        ]);

        $this->assertTrue($log->is_excursion);
        $this->assertEquals('TEMP_EXCURSION', $order->fresh()->condition_status);
        $this->assertDatabaseHas('movement_exceptions', [
            'movement_order_id' => $order->id,
            'exception_type' => 'TEMP_EXCURSION',
            'severity' => 'CRITICAL',
        ]);
    }

    /** Test 5: Reverse RMA Quarantine Gate & Legacy Car Carrier Backward Compatibility */
    public function test_reverse_rma_requires_quarantine_and_legacy_car_carrier_is_unbroken(): void
    {
        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();
        Auth::guard('web')->setUser($smaAdmin);

        $workflow = app(MovementWorkflowService::class);
        $disposition = app(DispositionService::class);

        $rmaProfile = MovementProfile::where('code', 'REVERSE_RMA_RETURN')->firstOrFail();
        $rmaOrder = $workflow->createOrder([
            'movement_profile_id' => $rmaProfile->id,
            'origin_label' => 'Toko Ritel Jakarta',
            'destination_label' => 'Gudang Retur Cikarang',
            'items' => [
                [
                    'item_code' => 'SKU-RET-01',
                    'item_name' => 'Elektronik Retur',
                    'uom' => 'UNIT',
                    'planned_qty' => 5,
                ],
            ],
        ]);

        // Disposition before quarantine/grading must fail
        try {
            $disposition->dispose($rmaOrder, 'RESTOCK');
            $this->fail('Expected InvalidArgumentException before quarantine grading');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('karantina & grading', $e->getMessage());
        }

        // Quarantine & Grade -> then Dispose
        $disposition->quarantineAndGrade($rmaOrder, 'GRADE_A', 'Kemasan utuh, lulus QC');
        $disposed = $disposition->dispose($rmaOrder->fresh('profile'), 'RESTOCK', 'Dikembalikan ke stok layak jual');

        $this->assertEquals('DISPOSED', $disposed->lifecycle_status);
        $this->assertDatabaseHas('movement_outbox_events', [
            'movement_order_id' => $rmaOrder->id,
            'event_type' => 'movement.rma_disposed',
        ]);

        // Backward Compatibility Check for APP_CAR_CARRIER Delivery + TrackingEventService::record
        $carAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        Auth::guard('web')->setUser($carAdmin);
        $legacyDelivery = Delivery::first();
        $this->assertNotNull($legacyDelivery);

        $ev = TrackingEventService::record(
            $legacyDelivery->id,
            'BACKWARD_COMPAT_CHECK',
            'Verifikasi backward compatibility Car Carrier'
        );
        $this->assertEquals($legacyDelivery->id, $ev->delivery_id);
        $this->assertNull($ev->movement_order_id);
    }

    /** Test 6: 2-Tier User Scope (Beyond Company vs In Company) & Blueprint Role Catalog */
    public function test_two_tier_user_scope_beyond_company_vs_in_company_and_role_catalog(): void
    {
        $superAdmin = User::where('user_scope', User::SCOPE_BEYOND_COMPANY)->first();
        $this->assertNotNull($superAdmin, 'At least one Super Admin must be backfilled as beyond_company');
        $this->assertNull($superAdmin->company_id);
        $this->assertTrue($superAdmin->isBeyondCompany());
        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($superAdmin->isCompanyAdmin());

        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();
        $this->assertEquals(User::SCOPE_IN_COMPANY, $smaAdmin->user_scope);
        $this->assertNotNull($smaAdmin->company_id);
        $this->assertTrue($smaAdmin->isInCompany());
        $this->assertTrue($smaAdmin->isCompanyAdmin());
        $this->assertFalse($smaAdmin->isSuperAdmin());

        $mrkCompany = Company::where('code', 'MRK')->firstOrFail();
        $warehouseCompany = Company::where('code', 'SMA')->firstOrFail();

        $mrkRoles = \App\Services\Company\UserRoleCatalog::allowedInCompanyRoleNames($mrkCompany);
        $warehouseRoles = \App\Services\Company\UserRoleCatalog::allowedInCompanyRoleNames($warehouseCompany);

        $this->assertContains('company admin', $warehouseRoles);
        $this->assertContains('admin planner', $warehouseRoles);
        $this->assertNotContains('super admin', $warehouseRoles);
        $this->assertNotContains('admin sq coordinator', $warehouseRoles);
        $this->assertNotContains('admin sq coordinator', $mrkRoles);

        $sanitized = \App\Services\Company\UserRoleCatalog::sanitizeInCompanyRoles(
            ['super admin', 'company admin', 'admin sq coordinator'],
            $warehouseCompany
        );
        $this->assertEquals(['company admin'], $sanitized);
    }

    /** Test 7: Cold Chain End-to-End (FEFO, Pre-Cooling Gate, Excursion CAPA, e-POD, Reconcile & 6 KPIs) */
    public function test_cold_chain_end_to_end_precooling_fefo_excursion_capa_and_kpis(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $workflow = app(MovementWorkflowService::class);
        $telemetry = app(ColdChainTelemetryService::class);
        $escalation = app(\App\Services\Movement\ExceptionEscalationService::class);
        $handoff = app(CustodyHandoffService::class);
        $reconciler = app(ReconciliationService::class);
        $kpiService = app(\App\Services\Movement\ColdChainKpiService::class);

        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();

        // 1. Expired item must be rejected by FEFO rule
        try {
            $workflow->createOrder([
                'movement_profile_id' => $coldProfile->id,
                'origin_label' => 'Cold Storage Marunda',
                'destination_label' => 'Central Kitchen Jakarta',
                'domain_attributes' => ['min_temp_c' => -22, 'max_temp_c' => -15],
                'items' => [
                    [
                        'item_type' => 'BATCH',
                        'item_code' => 'EXP-BEEF-01',
                        'item_name' => 'Daging Expired',
                        'uom' => 'KG',
                        'planned_qty' => 50,
                        'batch_lot_number' => 'LOT-EXP',
                        'expired_at' => now()->subDays(2)->format('Y-m-d'),
                    ],
                ],
            ]);
            $this->fail('Expected InvalidArgumentException for expired FEFO item');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('kedaluwarsa', $e->getMessage());
        }

        // Create valid Cold Chain order
        $order = $workflow->createOrder([
            'movement_profile_id' => $coldProfile->id,
            'source_doc_type' => 'DO',
            'source_doc_number' => 'DO-E2E-COLD-01',
            'origin_label' => 'Cold Storage Marunda',
            'destination_label' => 'Central Kitchen Bandung',
            'domain_attributes' => ['min_temp_c' => -22, 'max_temp_c' => -15],
            'items' => [
                [
                    'item_type' => 'BATCH',
                    'item_code' => 'BEEF-E2E-01',
                    'item_name' => 'Daging Sapi Beku E2E',
                    'uom' => 'KG',
                    'planned_qty' => 100,
                    'batch_lot_number' => 'LOT-E2E-01',
                    'expired_at' => now()->addDays(15)->format('Y-m-d'),
                    'fefo_compliant' => true,
                ],
            ],
        ]);

        // 2. Transition to DISPATCHED must fail before safe PRE_COOLING log
        try {
            $workflow->transitionLifecycle($order, 'DISPATCHED');
            $this->fail('Expected InvalidArgumentException before pre-cooling log');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Pre-cooling gate gagal', $e->getMessage());
        }

        // 3. Record safe PRE_COOLING log -> DISPATCHED succeeds
        $telemetry->record($order, [
            'sensor_id' => 'REEFER-E2E-01',
            'reading_stage' => 'PRE_COOLING',
            'temperature_c' => -18.5,
            'door_open' => false,
        ]);

        $dispatched = $workflow->transitionLifecycle($order->fresh(), 'DISPATCHED');
        $this->assertEquals('DISPATCHED', $dispatched->lifecycle_status);
        $this->assertEquals('IN_TRANSIT', $dispatched->transport_status);

        // 4. Excursion -6.5°C -> raise CRITICAL exception -> acknowledge -> intervene -> resolve
        $telemetry->record($dispatched, [
            'sensor_id' => 'REEFER-E2E-01',
            'reading_stage' => 'IN_TRANSIT',
            'temperature_c' => -6.5,
            'door_open' => false,
        ]);

        $ex = \App\Models\Movement\MovementException::where('movement_order_id', $order->id)
            ->where('exception_type', 'TEMP_EXCURSION')
            ->firstOrFail();
        $this->assertEquals('CRITICAL', $ex->severity);

        $acked = $escalation->acknowledge($ex, 'Notifikasi diterima operator');
        $this->assertNotNull($acked->acknowledged_at);

        $intervened = $escalation->recordIntervention($acked, 'Reset kompresor reefer', 'Door seal freeze');
        $this->assertNotNull($intervened->first_intervention_at);

        $resolved = $escalation->resolve($intervened, 'Suhu kembali -18C');
        $this->assertNotNull($resolved->resolved_at);

        // 5. Handoff with delivery_temp_c = -17.8 & reconcile with loss_cause_code = TEMP_EXCURSION -> COMPLETED
        $workflow->transitionLifecycle($order->fresh(), 'ARRIVED');
        $handoff->handoff($order->fresh(), [
            'handoff_type' => 'EPOD',
            'to_custodian_name' => 'Chef Bandung',
            'delivery_temp_c' => -17.8,
            'seal_intact' => true,
        ]);

        $item = $order->items->first();
        $reconciler->reconcile($order->fresh(), [[
            'item_id' => $item->id,
            'dispatched_qty' => 100,
            'received_good_qty' => 98,
            'received_damaged_qty' => 2,
            'shortage_qty' => 0,
            'remaining_transit_qty' => 0,
            'loss_cause_code' => 'TEMP_EXCURSION',
        ]]);

        $completed = $workflow->transitionLifecycle($order->fresh(), 'COMPLETED');
        $this->assertEquals('COMPLETED', $completed->lifecycle_status);

        // 6. Verify ColdChainKpiService returns all 6 KPIs with valid numeric values
        $kpis = $kpiService->calculateForActiveCompany();
        $this->assertArrayHasKey('temp_compliance_pct', $kpis);
        $this->assertArrayHasKey('record_coverage_pct', $kpis);
        $this->assertArrayHasKey('excursion_response_min', $kpis);
        $this->assertArrayHasKey('fefo_compliance_pct', $kpis);
        $this->assertArrayHasKey('spoilage_loss_pct', $kpis);
        $this->assertArrayHasKey('expiring_batches', $kpis);
        $this->assertEquals(100.0, $kpis['record_coverage_pct']);
        $this->assertGreaterThan(0, $kpis['spoilage_loss_pct']);
        $this->assertGreaterThanOrEqual(1, $kpis['expiring_batches']);
    }

    /** Test 8: 3PL Company Cannot Create Cold Chain Order */
    public function test_3pl_company_cannot_create_cold_chain_order(): void
    {
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $this->actingAs($mrkAdmin, 'web');

        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();

        $res = $this->postJson('/admin/movements/store', [
            'movement_profile_id' => $coldProfile->id,
            'origin_label' => 'Depo Tanjung Priok',
            'destination_label' => 'DC Cikarang',
            'items' => [
                [
                    'item_code' => 'SKU-TEST-01',
                    'item_name' => 'Frozen Item',
                    'uom' => 'KG',
                    'planned_qty' => 10,
                ],
            ],
        ]);

        $res->assertStatus(422);
    }

    /** Test 9: Non-Cold-Chain Order Rejects Telemetry Endpoint */
    public function test_non_cold_chain_order_rejects_telemetry_endpoint(): void
    {
        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();
        $this->actingAs($smaAdmin, 'web');

        $whOrder = MovementOrder::where('movement_number', 'STO-SMA-202611-001')->firstOrFail();

        $res = $this->postJson("/admin/movements/{$whOrder->id}/telemetry", [
            'sensor_id' => 'FAKE-SENSOR',
            'temperature_c' => -18.0,
        ]);

        $this->assertTrue(in_array($res->status(), [403, 422], true));
    }

    /** Test 10: ColdChainKpiService Ignores General Warehouse Items */
    public function test_cold_chain_kpi_ignores_general_warehouse_items(): void
    {
        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();
        $this->actingAs($smaAdmin, 'web');

        $whProfile = MovementProfile::where('code', 'INTER_WAREHOUSE_TRANSFER')->firstOrFail();
        $workflow = app(MovementWorkflowService::class);
        $reconciler = app(ReconciliationService::class);

        $whOrder = $workflow->createOrder([
            'movement_profile_id' => $whProfile->id,
            'origin_label' => 'Gudang A',
            'destination_label' => 'Gudang B',
            'items' => [
                [
                    'item_type' => 'SKU',
                    'item_code' => 'WH-DRY-99',
                    'item_name' => 'Biskuit Kering',
                    'uom' => 'CARTON',
                    'planned_qty' => 100,
                    'expired_at' => now()->addDays(5)->format('Y-m-d'),
                ],
            ],
        ]);

        $item = $whOrder->items->first();
        $reconciler->reconcile($whOrder, [[
            'item_id' => $item->id,
            'dispatched_qty' => 100,
            'received_good_qty' => 50,
            'received_damaged_qty' => 50,
            'shortage_qty' => 0,
            'remaining_transit_qty' => 0,
            'loss_cause_code' => 'EXPIRED_SHELF_LIFE',
        ]]);

        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');
        $kpis = app(\App\Services\Movement\ColdChainKpiService::class)->calculateForActiveCompany();

        // FOOD only has its own 1 seeded cold chain item (400 kg dispatched, 0 damaged)
        $this->assertEquals(0.0, $kpis['spoilage_loss_pct']);
        $this->assertEquals(100.0, $kpis['fefo_compliance_pct']);
        $this->assertEquals(1, $kpis['expiring_batches']);
    }

    /** Test 11: Pre-Cooling Requires PRE_COOLING Stage & Excursion Must Be RESOLVED Before COMPLETED */
    public function test_cold_chain_precooling_requires_precooling_stage_and_resolved_excursion_before_complete(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();
        $workflow = app(MovementWorkflowService::class);
        $telemetry = app(ColdChainTelemetryService::class);
        $escalation = app(\App\Services\Movement\ExceptionEscalationService::class);

        $order = $workflow->createOrder([
            'movement_profile_id' => $coldProfile->id,
            'origin_label' => 'Cold Storage A',
            'destination_label' => 'Hub B',
            'domain_attributes' => ['min_temp_c' => -22, 'max_temp_c' => -15],
            'items' => [
                [
                    'item_type' => 'BATCH',
                    'item_code' => 'FISH-01',
                    'item_name' => 'Fillet Salmon Beku',
                    'uom' => 'KG',
                    'planned_qty' => 50,
                    'batch_lot_number' => 'LOT-FISH-01',
                    'expired_at' => now()->addDays(20)->format('Y-m-d'),
                ],
            ],
        ]);

        // Log with IN_TRANSIT stage must NOT pass pre-cooling gate
        $telemetry->record($order, [
            'sensor_id' => 'S-01',
            'reading_stage' => 'IN_TRANSIT',
            'temperature_c' => -18.5,
            'door_open' => false,
        ]);

        try {
            $workflow->transitionLifecycle($order->fresh(), 'DISPATCHED');
            $this->fail('Expected InvalidArgumentException when only IN_TRANSIT log exists');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('PRE_COOLING', $e->getMessage());
        }

        // Now record valid PRE_COOLING log -> DISPATCHED succeeds
        $telemetry->record($order, [
            'sensor_id' => 'S-01',
            'reading_stage' => 'PRE_COOLING',
            'temperature_c' => -19.0,
            'door_open' => false,
        ]);
        $workflow->transitionLifecycle($order->fresh(), 'DISPATCHED');

        // Trigger excursion and intervene (IN_PROGRESS, not yet RESOLVED)
        $telemetry->record($order->fresh(), [
            'sensor_id' => 'S-01',
            'reading_stage' => 'IN_TRANSIT',
            'temperature_c' => -5.0,
            'door_open' => false,
        ]);
        $ex = \App\Models\Movement\MovementException::where('movement_order_id', $order->id)
            ->where('exception_type', 'TEMP_EXCURSION')
            ->firstOrFail();
        $escalation->recordIntervention($ex, 'Cek kompresor');

        // Transition to COMPLETED must fail while exception is still IN_PROGRESS (not RESOLVED)
        try {
            $workflow->transitionLifecycle($order->fresh(), 'COMPLETED');
            $this->fail('Expected InvalidArgumentException while exception is not RESOLVED');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('RESOLVED', $e->getMessage());
        }

        // Resolve exception, complete e-POD & reconciliation -> COMPLETED succeeds
        $escalation->resolve($ex->fresh(), 'Suhu normal kembali');
        $workflow->transitionLifecycle($order->fresh(), 'ARRIVED');
        app(CustodyHandoffService::class)->handoff($order->fresh(), [
            'handoff_type' => 'EPOD',
            'to_custodian_name' => 'Chef Hub B',
            'delivery_temp_c' => -18.2,
        ]);
        $item = $order->items->first();
        app(ReconciliationService::class)->reconcile($order->fresh(), [[
            'item_id' => $item->id,
            'dispatched_qty' => 50,
            'received_good_qty' => 50,
            'received_damaged_qty' => 0,
            'shortage_qty' => 0,
            'remaining_transit_qty' => 0,
        ]]);

        $completed = $workflow->transitionLifecycle($order->fresh(), 'COMPLETED');
        $this->assertEquals('COMPLETED', $completed->lifecycle_status);
    }

    /** Test 12: Dashboard Only Loads Metrics & Component For Active Blueprint */
    public function test_dashboard_only_loads_metrics_for_active_blueprint(): void
    {
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $this->actingAs($mrkAdmin, 'web');
        $resMrk = $this->get('/admin/dashboard');
        $resMrk->assertStatus(200);
        $propsMrk = $resMrk->original->getData()['page']['props']['additional'];
        $this->assertEquals('APP_3PL_UNIVERSAL', $propsMrk['experience']['blueprint_code']);
        $this->assertArrayHasKey('fleet_availability', $propsMrk['metrics']);
        $this->assertArrayNotHasKey('temp_compliance_pct', $propsMrk['metrics']);
        $this->assertEmpty($propsMrk['recent_telemetry']);

        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();
        $this->actingAs($smaAdmin, 'web');
        $resSma = $this->get('/admin/dashboard');
        $resSma->assertStatus(200);
        $propsSma = $resSma->original->getData()['page']['props']['additional'];
        $this->assertEquals('APP_WAREHOUSE_DIST', $propsSma['experience']['blueprint_code']);
        $this->assertArrayHasKey('perfect_order_rate', $propsSma['metrics']);
        $this->assertArrayNotHasKey('fleet_availability', $propsSma['metrics']);
        $this->assertEmpty($propsSma['recent_telemetry']);

        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');
        $resFood = $this->get('/admin/dashboard');
        $resFood->assertStatus(200);
        $propsFood = $resFood->original->getData()['page']['props']['additional'];
        $this->assertEquals('APP_COLD_CHAIN_FOOD', $propsFood['experience']['blueprint_code']);
        $this->assertArrayHasKey('temp_compliance_pct', $propsFood['metrics']);
        $this->assertArrayNotHasKey('perfect_order_rate', $propsFood['metrics']);
    }

    /** Test 13: Movement Order Persists and Renders Route Geometry & Stops */
    public function test_movement_order_persists_and_renders_route_geometry_and_stops(): void
    {
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $this->actingAs($mrkAdmin, 'web');

        $profile = MovementProfile::where('code', 'CROSS_DOCKING')->firstOrFail();

        $routeStops = [
            [
                'name' => 'Origin Hub Jakarta',
                'latitude' => -6.2088,
                'longitude' => 106.8456,
                'type' => 'pickup',
                'pool_type' => 'origin',
                'status_pool' => false,
            ],
            [
                'name' => 'Transit Hub Semarang',
                'latitude' => -6.9667,
                'longitude' => 110.4167,
                'type' => 'transit',
                'pool_type' => 'transit',
                'status_pool' => false,
            ],
            [
                'name' => 'Destination DC Surabaya',
                'latitude' => -7.2575,
                'longitude' => 112.7521,
                'type' => 'dropoff',
                'pool_type' => 'destination',
                'status_pool' => false,
            ],
        ];

        $routeGeometry = [
            'type' => 'LineString',
            'coordinates' => [
                [106.8456, -6.2088],
                [110.4167, -6.9667],
                [112.7521, -7.2575],
            ],
        ];

        $res = $this->post('/admin/movements/store', [
            'movement_profile_id' => $profile->id,
            'origin_label' => 'Origin Hub Jakarta',
            'origin_lat' => -6.2088,
            'origin_lng' => 106.8456,
            'destination_label' => 'Destination DC Surabaya',
            'destination_lat' => -7.2575,
            'destination_lng' => 112.7521,
            'planned_distance_km' => 785.5,
            'estimated_duration_min' => 540,
            'route_stops' => $routeStops,
            'route_geometry' => $routeGeometry,
            'sender_name' => 'Budi Jakarta',
            'recipient_name' => 'Dewi Surabaya',
            'items' => [
                [
                    'item_code' => 'SKU-ROUTE-01',
                    'item_name' => 'Barang Lintas Jawa',
                    'planned_qty' => 100,
                    'uom' => 'BOX',
                ],
            ],
        ]);

        $res->assertSessionHasNoErrors();
        $order = MovementOrder::where('origin_label', 'Origin Hub Jakarta')->latest('id')->firstOrFail();

        $this->assertEquals(-6.2088, (float) $order->origin_lat);
        $this->assertEquals(106.8456, (float) $order->origin_lng);
        $this->assertEquals(-7.2575, (float) $order->destination_lat);
        $this->assertEquals(112.7521, (float) $order->destination_lng);
        $this->assertEquals(785.5, (float) $order->planned_distance_km);
        $this->assertEquals(540, (int) $order->estimated_duration_min);
        $this->assertIsArray($order->route_stops);
        $this->assertCount(3, $order->route_stops);
        $this->assertIsArray($order->route_geometry);
        $this->assertEquals('LineString', $order->route_geometry['type']);

        // Test Show endpoint returns route_stops
        $showRes = $this->get("/admin/movements/{$order->id}");
        $showRes->assertStatus(200);
        $props = $showRes->original->getData()['page']['props'];
        $this->assertNotEmpty($props['order']['route_stops']);
    }
}
