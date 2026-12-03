<?php

namespace Tests\Feature\ColdChain;

use App\Models\ColdChain\ColdCapaDisposition;
use App\Models\ColdChain\ColdChamber;
use App\Models\ColdChain\ColdInventoryBatch;
use App\Models\ColdChain\ColdRecallCampaign;
use App\Models\Company;
use App\Models\Movement\ColdChainShipment;
use App\Models\Movement\MovementItem;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementOutboxEvent;
use App\Models\Movement\MovementProfile;
use App\Models\User;
use App\Services\ColdChain\CapaDispositionService;
use App\Services\ColdChain\ColdRecallEngine;
use App\Services\ColdChain\FefoAllocationEngine;
use App\Services\ColdChain\LotGenealogyService;
use App\Services\Movement\MovementWorkflowService;
use Database\Seeders\ColdChainEnterpriseSeeder;
use Database\Seeders\CompanyAppBlueprintSeeder;
use Database\Seeders\MovementProfileSeeder;
use Database\Seeders\MultiCompanySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ColdChainPhaseCTest extends TestCase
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

    public function test_lot_genealogy_traces_chamber_shipments_and_recipients_for_active_company(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $chamber = ColdChamber::firstOrCreate([
            'company_id' => $foodAdmin->company_id,
            'code' => 'CH-TEST-GEN-01',
        ], [
            'name' => 'Chamber Test Genealogy',
            'temp_regime' => 'CHILLED',
            'target_min_c' => 2.0,
            'target_max_c' => 8.0,
            'capacity_pallets' => 50,
            'status' => 'NORMAL',
        ]);

        $batch = ColdInventoryBatch::create([
            'company_id' => $foodAdmin->company_id,
            'cold_chamber_id' => $chamber->id,
            'batch_lot_number' => 'LOT-TRACE-202611-99',
            'sku_code' => 'DAIRY-YOGURT-01',
            'sku_name' => 'Greek Yogurt Chilled',
            'uom' => 'KARTON',
            'temp_regime' => 'CHILLED',
            'qty_on_hand' => 120.0,
            'qty_reserved' => 20.0,
            'qc_status' => 'RELEASED',
            'manufactured_at' => now()->subDays(5),
            'expired_at' => now()->addDays(25),
            'coa_number' => 'COA-DAIRY-999',
        ]);

        // Buat order pengiriman membawa lot ini
        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();
        $order = app(MovementWorkflowService::class)->createOrder([
            'movement_profile_id' => $coldProfile->id,
            'origin_label' => 'Cold Storage Marunda',
            'destination_label' => 'Supermarket Grand Lucky SCBD',
            'domain_attributes' => ['min_temp_c' => 2.0, 'max_temp_c' => 8.0],
            'items' => [
                [
                    'item_code' => 'DAIRY-YOGURT-01',
                    'item_name' => 'Greek Yogurt Chilled',
                    'uom' => 'KARTON',
                    'planned_qty' => 20.0,
                    'batch_lot_number' => 'LOT-TRACE-202611-99',
                    'expired_at' => now()->addDays(25)->toDateString(),
                ],
            ],
        ]);
        $order->update([
            'recipient_name' => 'Manager Toko SCBD',
            'lifecycle_status' => 'IN_TRANSIT',
        ]);

        // Buat batch di company lain dengan nomor lot sama untuk menguji isolasi multi-tenant
        $otherCompany = Company::where('id', '!=', $foodAdmin->company_id)->firstOrFail();
        $otherChamber = ColdChamber::create([
            'company_id' => $otherCompany->id,
            'code' => 'CH-OTHER-01',
            'name' => 'Other Chamber',
            'temp_regime' => 'CHILLED',
            'target_min_c' => 2.0,
            'target_max_c' => 8.0,
            'capacity_pallets' => 10,
            'status' => 'NORMAL',
        ]);
        ColdInventoryBatch::create([
            'company_id' => $otherCompany->id,
            'cold_chamber_id' => $otherChamber->id,
            'batch_lot_number' => 'LOT-TRACE-202611-99',
            'sku_code' => 'DAIRY-OTHER-99',
            'sku_name' => 'Other Leaked Batch',
            'uom' => 'KARTON',
            'temp_regime' => 'CHILLED',
            'qty_on_hand' => 999.0,
            'qty_reserved' => 0.0,
            'qc_status' => 'RELEASED',
            'expired_at' => now()->addDays(30),
        ]);

        $service = app(LotGenealogyService::class);
        $result = $service->traceLot('LOT-TRACE-202611-99');

        $this->assertEquals('LOT-TRACE-202611-99', $result['batch_lot_number']);
        $this->assertCount(1, $result['batches'], 'Genealogy tidak boleh membocorkan batch dari company lain.');
        $this->assertEquals(120.0, (float) $result['hulu']['total_qty_on_hand']);
        $this->assertCount(1, $result['orders']);
        $this->assertEquals('Supermarket Grand Lucky SCBD', $result['destinations'][0]);
        $this->assertEquals('Manager Toko SCBD', $result['recipients'][0]);
        $this->assertEquals(20.0, (float) $result['hilir']['qty_in_transit']);
    }

    public function test_one_click_cold_recall_locks_fefo_stock_quarantines_orders_and_emits_outbox(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $chamber = ColdChamber::firstOrCreate([
            'company_id' => $foodAdmin->company_id,
            'code' => 'CH-TEST-RECALL-01',
        ], [
            'name' => 'Chamber Recall Test',
            'temp_regime' => 'FROZEN',
            'target_min_c' => -22.0,
            'target_max_c' => -18.0,
            'capacity_pallets' => 100,
            'status' => 'NORMAL',
        ]);

        $batch = ColdInventoryBatch::create([
            'company_id' => $foodAdmin->company_id,
            'cold_chamber_id' => $chamber->id,
            'batch_lot_number' => 'LOT-RECALL-202611-01',
            'sku_code' => 'BEEF-WAGYU-RECALL-TEST',
            'sku_name' => 'Wagyu Beef A5 Ribeye',
            'uom' => 'KG',
            'temp_regime' => 'FROZEN',
            'qty_on_hand' => 80.0,
            'qty_reserved' => 0.0,
            'qc_status' => 'RELEASED',
            'manufactured_at' => now()->subDays(10),
            'expired_at' => now()->addDays(40),
        ]);

        // Verifikasi sebelum recall, batch tersedia di FEFO suggestion
        $fefoEngine = app(FefoAllocationEngine::class);
        $initialSuggestions = $fefoEngine->suggestFefoBatches('BEEF-WAGYU-RECALL-TEST', 20.0, 'FROZEN');
        $this->assertNotEmpty($initialSuggestions['batches']);
        $this->assertEquals('LOT-RECALL-202611-01', $initialSuggestions['batches'][0]['batch_lot_number']);

        // Buat order aktif yang membawa lot ini
        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();
        $order = app(MovementWorkflowService::class)->createOrder([
            'movement_profile_id' => $coldProfile->id,
            'origin_label' => 'Cold Storage Marunda',
            'destination_label' => 'Hotel Mulia Senayan',
            'domain_attributes' => ['min_temp_c' => -20.0, 'max_temp_c' => -15.0],
            'items' => [
                [
                    'item_code' => 'BEEF-WAGYU-RECALL-TEST',
                    'item_name' => 'Wagyu Beef A5 Ribeye',
                    'uom' => 'KG',
                    'planned_qty' => 15.0,
                    'batch_lot_number' => 'LOT-RECALL-202611-01',
                    'expired_at' => now()->addDays(40)->toDateString(),
                ],
            ],
        ]);

        // Eksekusi 1-Click Recall
        $recallEngine = app(ColdRecallEngine::class);
        $campaign = $recallEngine->initiateRecall(
            batchLotNumber: 'LOT-RECALL-202611-01',
            severity: 'CLASS_I_CRITICAL',
            reason: 'Ditemukan hasil positif bakteri Listeria monocytogenes pada uji petik berkala.'
        );

        $this->assertInstanceOf(ColdRecallCampaign::class, $campaign);
        $this->assertEquals('ACTIVE', $campaign->status);
        $this->assertStringStartsWith('RCL-', $campaign->recall_code);
        $this->assertEquals('CLASS_I_CRITICAL', $campaign->severity);

        // 1. Verifikasi batch diubah ke RECALLED
        $this->assertEquals('RECALLED', $batch->fresh()->qc_status);

        // 2. Verifikasi FEFO allocation memblokir lot ini
        $fefoAfterRecall = $fefoEngine->suggestFefoBatches('BEEF-WAGYU-RECALL-TEST', 20.0, 'FROZEN');
        $lotNumbersInFefo = array_column($fefoAfterRecall['batches'], 'batch_lot_number');
        $this->assertNotContains('LOT-RECALL-202611-01', $lotNumbersInFefo, 'Lot yang di-recall tidak boleh dialokasikan oleh FEFO.');

        // 3. Verifikasi order dikarantina
        $order->load(['coldChainShipment', 'exceptions']);
        $this->assertEquals('AUTO_QUARANTINED', $order->coldChainShipment->release_decision);
        $this->assertEquals('QUARANTINED', $order->coldChainShipment->compliance_status);
        $this->assertEquals('REQUIRED', $order->coldChainShipment->capa_status);

        // 4. Verifikasi tiket insiden recall terbit
        $recallException = $order->exceptions->where('exception_type', 'PRODUCT_RECALL')->first();
        $this->assertNotNull($recallException);
        $this->assertEquals('CRITICAL', $recallException->severity);

        // 5. Verifikasi Outbox event ERP terbentuk
        $outbox = MovementOutboxEvent::where('event_type', 'cold_chain.lot_recalled')
            ->where('target_erp_module', 'Inventory V2')
            ->latest('id')
            ->first();
        $this->assertNotNull($outbox);
        $this->assertEquals($campaign->recall_code, $outbox->payload['recall_code']);
        $this->assertEquals('LOT-RECALL-202611-01', $outbox->payload['batch_lot_number']);
    }

    public function test_capa_disposition_destroy_cod_generates_certificate_and_writeoff_outbox(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();
        $order = app(MovementWorkflowService::class)->createOrder([
            'movement_profile_id' => $coldProfile->id,
            'origin_label' => 'Cold Storage Marunda',
            'destination_label' => 'Central Kitchen Pasteur Bandung',
            'domain_attributes' => ['min_temp_c' => -20.0, 'max_temp_c' => -15.0],
            'items' => [
                [
                    'item_code' => 'FROZEN-CHICKEN-NUGGET',
                    'item_name' => 'Chicken Nugget Premium 500g',
                    'uom' => 'KARTON',
                    'planned_qty' => 50.0,
                ],
            ],
        ]);

        /** @var ColdChainShipment $shipment */
        $shipment = $order->coldChainShipment;
        $shipment->update([
            'release_decision' => 'AUTO_QUARANTINED',
            'compliance_status' => 'QUARANTINED',
            'capa_status' => 'REQUIRED',
        ]);

        $dispositionService = app(CapaDispositionService::class);
        $disposition = $dispositionService->recordDisposition($shipment, [
            'decision' => 'DESTROY_COD',
            'root_cause_category' => 'REEFER_MECHANICAL',
            'root_cause_detail' => 'Genset reefer meledak dan suhu kompartemen melonjak ke +28°C selama 5 jam.',
            'corrective_action' => 'Muatan disegel dan ditolak di dock penerima untuk dilakukan pemusnahan resmi.',
            'preventive_action' => 'Vendor genset diganti dan dilakukan overhaul generator seluruh armada FTL.',
            'disposed_qty' => 50.0,
        ]);

        $this->assertInstanceOf(ColdCapaDisposition::class, $disposition);
        $this->assertEquals('DESTROY_COD', $disposition->decision);
        $this->assertNotNull($disposition->cod_certificate_number);
        $this->assertMatchesRegularExpression('/^COD-\d{8}-\d{4}$/', $disposition->cod_certificate_number);

        // Verifikasi shipment status tertutup
        $shipment->refresh();
        $this->assertEquals('CLOSED', $shipment->capa_status);
        $this->assertEquals('AUTO_QUARANTINED', $shipment->release_decision);
        $this->assertEquals('QUARANTINED', $shipment->compliance_status);

        // Verifikasi outbox write-off ke Inventory V2
        $writeOffEvent = MovementOutboxEvent::where('event_type', 'cold_chain.stock_written_off_cod')
            ->where('target_erp_module', 'Inventory V2')
            ->latest('id')
            ->first();

        $this->assertNotNull($writeOffEvent);
        $this->assertEquals($disposition->cod_certificate_number, $writeOffEvent->payload['cod_certificate_number']);
        $this->assertEquals(50.0, (float) $writeOffEvent->payload['disposed_qty']);
        $this->assertEquals('DESTROY_COD', $writeOffEvent->payload['decision']);
    }
}
