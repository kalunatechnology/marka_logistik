<?php

namespace Tests\Feature\Movement;

use App\Models\Movement\MovementOcrSettlement;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementProfile;
use App\Models\User;
use App\Services\Movement\MovementWorkflowService;
use App\Services\Movement\ThreePlKpiService;
use App\Services\Movement\WarehouseKpiService;
use Database\Seeders\CompanyAppBlueprintSeeder;
use Database\Seeders\MovementProfileSeeder;
use Database\Seeders\MultiCompanySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class KpiEngineAccuracyTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CompanyAppBlueprintSeeder::class);
        $this->seed(MovementProfileSeeder::class);
        $this->seed(MultiCompanySeeder::class);
    }

    public function test_three_pl_kpi_service_calculates_actual_empty_miles_cost_and_depot_turnaround(): void
    {
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $this->actingAs($mrkAdmin, 'web');

        $profile = MovementProfile::where('code', 'INTER_WAREHOUSE_TRANSFER')->firstOrFail();

        // Order 1: 780 km actual, 120 km empty -> total 900 km. Biaya: Rp 4.500.000 -> cost_per_km = 5000.
        // Depot: gate in 08:00, dispatch 09:30 -> 90 menit.
        $order = app(MovementWorkflowService::class)->createOrder([
            'movement_profile_id' => $profile->id,
            'origin_label' => 'Hub Marunda',
            'destination_label' => 'DC Semarang',
            'items' => [
                ['item_code' => 'SKU-01', 'item_name' => 'Sparepart FTL', 'planned_qty' => 10],
            ],
        ]);

        $order->update([
            'domain_category' => 'THREE_PL_UNIVERSAL',
            'actual_distance_km' => 780.0,
            'empty_distance_km' => 120.0,
            'actual_cost_idr' => 4500000.0,
            'origin_gate_in_at' => now()->startOfDay()->addHours(8),
            'actual_dispatch_at' => now()->startOfDay()->addHours(9)->addMinutes(30),
            'lifecycle_status' => 'IN_TRANSIT',
        ]);

        // Catat OCR settlement dengan status SUBMITTED
        MovementOcrSettlement::create([
            'company_id' => $mrkAdmin->company_id,
            'movement_order_id' => $order->id,
            'status' => 'SUBMITTED',
            'ocr_raw_text' => 'BBM Rp 4.500.000 Tol Cipali',
            'total_actual_cost_idr' => 4500000.0,
            'discrepancy_amount_idr' => 0.0,
        ]);

        $service = app(ThreePlKpiService::class);
        $kpi = $service->calculateForActiveCompany();

        // 120 / (780 + 120) * 100 = 13.333% -> 13.3%
        $this->assertEquals(13.3, $kpi['empty_miles_pct']);

        // Rp 4.500.000 / 900 km = 5000
        $this->assertEquals(5000, $kpi['cost_per_km']);

        // 90 menit
        $this->assertEquals(90.0, $kpi['depot_turnaround_min']);

        // 1 pending OCR
        $this->assertGreaterThanOrEqual(1, $kpi['ocr_pending_approval']);
    }

    public function test_warehouse_kpi_service_calculates_actual_dock_to_stock_and_waiting_time(): void
    {
        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();
        $this->actingAs($smaAdmin, 'web');

        $profile = MovementProfile::where('code', 'INTER_WAREHOUSE_TRANSFER')->firstOrFail();

        // Order WH:
        // Gate in 08:00, loading start 08:45 -> waiting_time_min = 45 menit
        // Actual arrival 14:00, putaway completed 16:30 -> dock_to_stock_hours = 2.5 jam
        $order = app(MovementWorkflowService::class)->createOrder([
            'movement_profile_id' => $profile->id,
            'origin_label' => 'Warehouse Cilandak',
            'destination_label' => 'Retail Store Bintaro',
            'items' => [
                ['item_code' => 'SKU-FMCG-01', 'item_name' => 'Karton Biskuit', 'planned_qty' => 50],
            ],
        ]);

        $order->update([
            'domain_category' => 'WAREHOUSE_DIST',
            'origin_gate_in_at' => now()->startOfDay()->addHours(8),
            'loading_start_at' => now()->startOfDay()->addHours(8)->addMinutes(45),
            'actual_arrival_at' => now()->startOfDay()->addHours(14),
            'putaway_completed_at' => now()->startOfDay()->addHours(16)->addMinutes(30),
            'lifecycle_status' => 'COMPLETED',
        ]);

        $service = app(WarehouseKpiService::class);
        $kpi = $service->calculateForActiveCompany();

        $this->assertEquals(45, $kpi['waiting_time_min']);
        $this->assertEquals(2.5, $kpi['dock_to_stock_hours']);
    }
}
