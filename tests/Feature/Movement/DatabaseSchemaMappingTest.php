<?php

namespace Tests\Feature\Movement;

use App\Models\CarUnit;
use App\Models\Delivery;
use App\Models\Loading;
use App\Models\Movement\ColdChainShipment;
use App\Models\Movement\MovementOcrSettlement;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaMappingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CompanyAppBlueprintSeeder::class);
        $this->seed(\Database\Seeders\MovementProfileSeeder::class);
        $this->seed(\Database\Seeders\MultiCompanySeeder::class);
    }

    public function test_critical_tables_have_company_id_column(): void
    {
        $tables = [
            'sos',
            'tracking_events',
            'vehicle_fuel_logs',
            'delivery_pools',
            'loadings',
            'unloadings',
            'movement_ocr_settlements',
            'cold_chain_shipments',
        ];

        foreach ($tables as $tbl) {
            $this->assertTrue(Schema::hasTable($tbl), "Table {$tbl} must exist");
            $this->assertTrue(Schema::hasColumn($tbl, 'company_id'), "Table {$tbl} must have company_id column");
        }
    }

    public function test_movement_order_cold_chain_and_ocr_settlement_relations_are_tenant_isolated(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $coldOrder = MovementOrder::where('movement_number', 'CLD-FOOD-202611-001')->firstOrFail();
        $coldShipment = ColdChainShipment::updateOrCreate(
            ['movement_order_id' => $coldOrder->id],
            [
                'company_id' => $foodAdmin->company_id,
                'temp_regime' => 'FROZEN',
                'min_temp_c' => -22.0,
                'max_temp_c' => -15.0,
                'pre_cooling_passed' => true,
                'pre_cooling_temp_c' => -18.5,
                'compliance_status' => 'COMPLIANT',
            ]
        );

        $this->assertNotNull($coldOrder->fresh()->coldChainShipment);
        $this->assertEquals($coldShipment->id, $coldOrder->fresh()->coldChainShipment->id);

        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $this->actingAs($mrkAdmin, 'web');

        // FOOD's coldChainShipment must not be visible under MRK tenant scope
        $this->assertNull(ColdChainShipment::find($coldShipment->id));

        $mrkProfile = MovementProfile::where('code', 'YARD_MOVEMENT')->firstOrFail();
        $mrkOrder = MovementOrder::where('company_id', $mrkAdmin->company_id)->first()
            ?? MovementOrder::create([
                'company_id' => $mrkAdmin->company_id,
                'movement_number' => 'SPM-TEST-OCR-01',
                'movement_profile_id' => $mrkProfile->id,
                'origin_label' => 'Depo Priok',
                'destination_label' => 'DC Cikarang',
            ]);

        $ocr = MovementOcrSettlement::create([
            'company_id' => $mrkAdmin->company_id,
            'movement_order_id' => $mrkOrder->id,
            'spm_number' => 'SPM-2026-001',
            'voucher_allowance_idr' => 1500000,
            'actual_fuel_idr' => 950000,
            'total_actual_cost_idr' => 1250000,
            'status' => 'SUBMITTED',
        ]);

        $this->assertNotNull($mrkOrder->fresh()->ocrSettlement);
        $this->assertEquals($ocr->id, $mrkOrder->fresh()->ocrSettlement->id);

        // MRK's ocrSettlement must not be visible under FOOD tenant scope
        $this->actingAs($foodAdmin, 'web');
        $this->assertNull(MovementOcrSettlement::find($ocr->id));
    }

    public function test_bsp_integration_tables_remain_intact_and_accessible(): void
    {
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $this->actingAs($mrkAdmin, 'web');

        $this->assertGreaterThanOrEqual(0, Delivery::count());
        $this->assertGreaterThanOrEqual(0, Loading::count());
        $this->assertGreaterThanOrEqual(0, CarUnit::count());
    }
}
