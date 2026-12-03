<?php

namespace Tests\Feature\ColdChain;

use App\Models\ColdChain\ColdChamber;
use App\Models\ColdChain\ColdInventoryBatch;
use App\Models\ColdChain\ColdIoTSensor;
use App\Models\ColdChain\ReeferCompartment;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementProfile;
use App\Models\User;
use App\Services\ColdChain\ColdChamberMonitoringService;
use App\Services\ColdChain\FefoAllocationEngine;
use App\Services\ColdChain\ReeferCalibrationGuard;
use App\Services\Movement\MovementWorkflowService;
use Database\Seeders\ColdChainEnterpriseSeeder;
use Database\Seeders\CompanyAppBlueprintSeeder;
use Database\Seeders\MovementProfileSeeder;
use Database\Seeders\MultiCompanySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use InvalidArgumentException;
use Tests\TestCase;

class ColdChainPhaseATest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CompanyAppBlueprintSeeder::class);
        $this->seed(MovementProfileSeeder::class);
        $this->seed(MultiCompanySeeder::class);
        $this->seed(ColdChainEnterpriseSeeder::class);
    }

    public function test_fefo_allocation_engine_prioritizes_earliest_expiry_and_rejects_unjustified_override(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $engine = app(FefoAllocationEngine::class);

        // 1. Suggestion test: SKU BEEF-WAGYU-A5 (Butuh 120 KG)
        // Batch 1 (LOT-WGY-202611-01) ada 100 KG (Exp 20 hari lagi)
        // Batch 2 (LOT-WGY-202611-02) ada 150 KG (Exp 60 hari lagi)
        $suggestion = $engine->suggestFefoBatches('BEEF-WAGYU-A5', 120.0, 'FROZEN');

        $this->assertTrue($suggestion['is_fully_satisfied']);
        $this->assertCount(2, $suggestion['batches']);
        $this->assertEquals('LOT-WGY-202611-01', $suggestion['batches'][0]['batch_lot_number']);
        $this->assertEquals(100.0, $suggestion['batches'][0]['allocated_qty']);
        $this->assertEquals('LOT-WGY-202611-02', $suggestion['batches'][1]['batch_lot_number']);
        $this->assertEquals(20.0, $suggestion['batches'][1]['allocated_qty']);

        // 2. Order allocation test & FEFO violation detection
        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();
        $order = app(MovementWorkflowService::class)->createOrder([
            'movement_profile_id' => $coldProfile->id,
            'origin_label' => 'Cold Storage Marunda',
            'destination_label' => 'Central Kitchen Bandung',
            'domain_attributes' => ['min_temp_c' => -20, 'max_temp_c' => -15],
            'items' => [
                [
                    'item_code' => 'BEEF-WAGYU-A5',
                    'item_name' => 'Wagyu Beef',
                    'uom' => 'KG',
                    'planned_qty' => 50,
                ],
            ],
        ]);

        $batch1 = ColdInventoryBatch::where('batch_lot_number', 'LOT-WGY-202611-01')->firstOrFail();
        $batch2 = ColdInventoryBatch::where('batch_lot_number', 'LOT-WGY-202611-02')->firstOrFail();

        // Mencoba memilih Batch 2 (exp lebih lama) padahal Batch 1 masih ada tanpa override_reason -> Harap gagal
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Alokasi melanggar urutan FEFO');

        $engine->allocateToOrder($order, [
            [
                'batch_id' => $batch2->id,
                'allocated_qty' => 50.0,
                'override_reason' => '', // Kosong!
            ],
        ]);
    }

    public function test_fefo_allocation_engine_allows_fefo_override_with_valid_reason(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $engine = app(FefoAllocationEngine::class);

        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();
        $order = app(MovementWorkflowService::class)->createOrder([
            'movement_profile_id' => $coldProfile->id,
            'origin_label' => 'Cold Storage Marunda',
            'destination_label' => 'Central Kitchen Bandung',
            'domain_attributes' => ['min_temp_c' => -20, 'max_temp_c' => -15],
            'items' => [
                [
                    'item_code' => 'BEEF-WAGYU-A5',
                    'item_name' => 'Wagyu Beef',
                    'uom' => 'KG',
                    'planned_qty' => 50,
                ],
            ],
        ]);

        $batch2 = ColdInventoryBatch::where('batch_lot_number', 'LOT-WGY-202611-02')->firstOrFail();

        // Alokasi batch 2 dengan override_reason valid
        $engine->allocateToOrder($order, [
            [
                'batch_id' => $batch2->id,
                'allocated_qty' => 40.0,
                'override_reason' => 'Permintaan khusus customer hotel bintang 5 untuk batch potong terbaru',
            ],
        ]);

        $allocation = $order->coldBatchAllocations()->first();
        $this->assertNotNull($allocation);
        $this->assertFalse($allocation->is_fefo_optimal);
        $this->assertEquals('Permintaan khusus customer hotel bintang 5 untuk batch potong terbaru', $allocation->override_reason);
        $this->assertEquals(40.0, $batch2->fresh()->qty_reserved);
    }

    public function test_reefer_calibration_guard_blocks_expired_calibration_and_mismatched_regime(): void
    {
        $guard = app(ReeferCalibrationGuard::class);

        $frontComp = ReeferCompartment::where('compartment_code', 'COMP-FRONT')->firstOrFail(); // Frozen, sensor valid
        $rearComp = ReeferCompartment::where('compartment_code', 'COMP-REAR')->firstOrFail();   // Chilled, sensor valid
        $expComp = ReeferCompartment::where('compartment_code', 'COMP-EXP-TEST')->firstOrFail(); // Frozen, sensor expired

        // 1. Lolos jika rezim cocok & sensor valid
        $guard->assertReadyForDispatch($frontComp->id, 'FROZEN');
        $guard->assertReadyForDispatch($rearComp->id, 'CHILLED');
        $this->assertTrue(true);

        // 2. Blokir jika rezim suhu tidak cocok (muatan FROZEN dimasukkan ke kompartemen CHILLED)
        try {
            $guard->assertReadyForDispatch($rearComp->id, 'FROZEN');
            $this->fail('Seharusnya gagal karena inkompatibilitas rezim suhu.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Inkompatibilitas Rezim Suhu', $e->getMessage());
        }

        // 3. Blokir jika sertifikat kalibrasi sensor telah kedaluwarsa (Standar BPOM CDOB)
        try {
            $guard->assertReadyForDispatch($expComp->id, 'FROZEN');
            $this->fail('Seharusnya diblokir karena sertifikat kalibrasi kedaluwarsa.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Blokir CDOB: Sertifikat kalibrasi sensor kompartemen telah kedaluwarsa', $e->getMessage());
        }
    }

    public function test_cold_chain_routes_accessible_only_by_cold_chain_company(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();

        // 1. Food Admin (APP_COLD_CHAIN_FOOD) -> 200 OK
        $this->actingAs($foodAdmin, 'web');
        $this->get('/admin/cold-chain/chambers')->assertOk();
        $this->get('/admin/cold-chain/inventory-fefo')->assertOk();
        $this->get('/admin/cold-chain/reefer-assets')->assertOk();

        // 2. Marka Admin (APP_3PL_UNIVERSAL) -> 403 Forbidden
        $this->actingAs($mrkAdmin, 'web');
        $this->get('/admin/cold-chain/chambers')->assertStatus(403);
        $this->get('/admin/cold-chain/inventory-fefo')->assertStatus(403);
        $this->get('/admin/cold-chain/reefer-assets')->assertStatus(403);

        // 3. Sinergi Admin (APP_WAREHOUSE_DIST) -> 403 Forbidden
        $this->actingAs($smaAdmin, 'web');
        $this->get('/admin/cold-chain/chambers')->assertStatus(403);
        $this->get('/admin/cold-chain/inventory-fefo')->assertStatus(403);
        $this->get('/admin/cold-chain/reefer-assets')->assertStatus(403);
    }

    public function test_cold_chamber_monitoring_service_records_temperature_and_sets_status(): void
    {
        $chamber = ColdChamber::where('code', 'CHM-FRZ-01')->firstOrFail(); // Target: -22C s/d -18C
        $service = app(ColdChamberMonitoringService::class);

        // Normal (-20.0C)
        $c1 = $service->recordChamberReading($chamber, -20.0, 80.0);
        $this->assertEquals('NORMAL', $c1->status);
        $this->assertEquals(-20.0, $c1->current_temp_c);

        // Warning (-18.5C, dalam margin 1C dari batas -18C)
        $c2 = $service->recordChamberReading($chamber, -18.5, 82.0);
        $this->assertEquals('WARNING', $c2->status);

        // Excursion (-15.0C, melebihi max -18C)
        $c3 = $service->recordChamberReading($chamber, -15.0, 90.0);
        $this->assertEquals('EXCURSION', $c3->status);
    }
}
