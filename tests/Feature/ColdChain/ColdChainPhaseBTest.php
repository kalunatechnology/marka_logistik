<?php

namespace Tests\Feature\ColdChain;

use App\Models\ColdChain\ColdShipmentLeg;
use App\Models\ColdChain\ReeferCompartment;
use App\Models\Movement\ColdChainShipment;
use App\Models\Movement\MovementException;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementProfile;
use App\Models\User;
use App\Services\ColdChain\MultiLegColdHandoffService;
use App\Services\ColdChain\ThermalBudgetEngine;
use App\Services\Movement\ColdChainTelemetryService;
use App\Services\Movement\MovementWorkflowService;
use Database\Seeders\ColdChainEnterpriseSeeder;
use Database\Seeders\CompanyAppBlueprintSeeder;
use Database\Seeders\MovementProfileSeeder;
use Database\Seeders\MultiCompanySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use InvalidArgumentException;
use Tests\TestCase;

class ColdChainPhaseBTest extends TestCase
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

    public function test_thermal_budget_engine_calculates_cumulative_minutes_degree_minutes_and_auto_quarantine(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();
        $order = app(MovementWorkflowService::class)->createOrder([
            'movement_profile_id' => $coldProfile->id,
            'origin_label' => 'Cold Storage Marunda',
            'destination_label' => 'Central Kitchen Bandung',
            'domain_attributes' => ['min_temp_c' => -20, 'max_temp_c' => -15],
            'items' => [
                [
                    'item_code' => 'BEEF-WAGYU-A5',
                    'item_name' => 'Wagyu Beef Ribeye',
                    'uom' => 'KG',
                    'planned_qty' => 50,
                ],
            ],
        ]);

        /** @var ColdChainShipment $shipment */
        $shipment = $order->coldChainShipment;
        $telemetryService = app(ColdChainTelemetryService::class);
        $engine = app(ThermalBudgetEngine::class);

        // 1. Catat 3 log suhu normal berurutan (-18°C)
        $t0 = now()->subMinutes(60);
        $telemetryService->record($order, [
            'sensor_id' => 'IOT-REEFER-F01',
            'temperature_c' => -18.0,
            'reading_stage' => 'IN_TRANSIT',
            'recorded_at' => $t0,
        ]);
        $telemetryService->record($order, [
            'sensor_id' => 'IOT-REEFER-F01',
            'temperature_c' => -18.5,
            'reading_stage' => 'IN_TRANSIT',
            'recorded_at' => $t0->copy()->addMinutes(10),
        ]);
        $telemetryService->record($order, [
            'sensor_id' => 'IOT-REEFER-F01',
            'temperature_c' => -17.8,
            'reading_stage' => 'IN_TRANSIT',
            'recorded_at' => $t0->copy()->addMinutes(20),
        ]);

        $shipment = $engine->recalculate($shipment->fresh());
        $this->assertEquals(0.0, (float) $shipment->cumulative_excursion_min);
        $this->assertEquals(0.0, (float) $shipment->degree_minutes_exposure);
        $this->assertEquals(0, $shipment->thermal_risk_score);
        $this->assertEquals('SAFE_TO_RELEASE', $shipment->release_decision);

        // 2. Tambah 2 log excursion (-8°C, padahal max -15°C -> deltaT = 7°C)
        // Log excursion 1 berjarak 20 menit dari log sebelumnya -> akumulasi 20 menit
        $telemetryService->record($order, [
            'sensor_id' => 'IOT-REEFER-F01',
            'temperature_c' => -8.0,
            'reading_stage' => 'IN_TRANSIT',
            'recorded_at' => $t0->copy()->addMinutes(40),
        ]);

        // Log excursion 2 berjarak 25 menit dari log excursion 1 -> total cumulative >= 45 menit (melebihi budget 30m)
        $telemetryService->record($order, [
            'sensor_id' => 'IOT-REEFER-F01',
            'temperature_c' => -8.0,
            'reading_stage' => 'IN_TRANSIT',
            'recorded_at' => $t0->copy()->addMinutes(65),
        ]);

        $shipment = $shipment->fresh();
        $this->assertGreaterThanOrEqual(40.0, (float) $shipment->cumulative_excursion_min);
        $this->assertGreaterThan(0.0, (float) $shipment->degree_minutes_exposure);
        $this->assertEquals('AUTO_QUARANTINED', $shipment->release_decision);
        $this->assertEquals('QUARANTINED', $shipment->compliance_status);
        $this->assertEquals('REQUIRED', $shipment->capa_status);

        // Verifikasi exception THERMAL_BUDGET_BREACHED terbentuk
        $budgetException = MovementException::where('movement_order_id', $order->id)
            ->where('exception_type', 'THERMAL_BUDGET_BREACHED')
            ->first();
        $this->assertNotNull($budgetException);
        $this->assertEquals('CRITICAL', $budgetException->severity);
    }

    public function test_multi_leg_hub_handoff_detects_dock_thermal_shock_and_checks_next_reefer_calibration(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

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
                    'planned_qty' => 30,
                ],
            ],
        ]);

        $shipment = $order->coldChainShipment;
        $multiLegService = app(MultiLegColdHandoffService::class);

        $frontComp = ReeferCompartment::where('compartment_code', 'COMP-FRONT')->firstOrFail(); // Valid Frozen
        $expComp = ReeferCompartment::where('compartment_code', 'COMP-EXP-TEST')->firstOrFail(); // Expired sensor

        // 1. Rencanakan 2 leg estafet: Leg 1 First-Mile, Leg 2 Linehaul
        $legs = $multiLegService->planLegs($shipment, [
            [
                'leg_type' => 'FIRST_MILE',
                'origin_label' => 'Cold Storage Marunda',
                'destination_label' => 'Cross-Dock Karawang',
                'reefer_compartment_id' => $frontComp->id,
            ],
            [
                'leg_type' => 'LINEHAUL',
                'origin_label' => 'Cross-Dock Karawang',
                'destination_label' => 'Central Kitchen Bandung',
                'reefer_compartment_id' => null, // akan ditentukan saat handoff
            ],
        ]);

        $this->assertCount(2, $legs);
        $leg1 = $legs->first();
        $leg2 = $legs->last();

        // 2. Mulai handoff dock pada Leg 1 dan simulasikan paparan waktu 25 menit (> 20m)
        $multiLegService->startHubHandoff($leg1);
        $this->assertEquals('AT_HUB_HANDOFF', $leg1->fresh()->status);

        // Mundurkan handoff_start_at sebanyak 25 menit untuk menguji Dock Thermal Shock
        $leg1->update([
            'handoff_start_at' => now()->subMinutes(25),
        ]);

        // Coba oper ke armada leg 2 dengan sensor yang sertifikat kalibrasinya expired -> CDOB Guard harus memblokir!
        try {
            $multiLegService->completeHubHandoff($leg1, -17.5, $expComp->id);
            $this->fail('Seharusnya ditolak karena sensor reefer leg berikutnya telah expired.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Blokir CDOB: Sertifikat kalibrasi sensor kompartemen telah kedaluwarsa', $e->getMessage());
        }

        // Oper ke armada leg 2 dengan kompartemen valid ($frontComp)
        $completedLeg1 = $multiLegService->completeHubHandoff($leg1, -17.5, $frontComp->id);
        $this->assertEquals('COMPLETED', $completedLeg1->status);
        $this->assertGreaterThanOrEqual(24.0, (float) $completedLeg1->thermal_exposure_min);

        // Verifikasi exception DOCK_THERMAL_SHOCK terpicu karena > 20 menit
        $shockException = MovementException::where('movement_order_id', $order->id)
            ->where('exception_type', 'DOCK_THERMAL_SHOCK')
            ->first();
        $this->assertNotNull($shockException);
        $this->assertEquals('HIGH', $shockException->severity);

        // Verifikasi leg 2 otomatis aktif (IN_TRANSIT) dengan kompartemen yang valid
        $this->assertEquals('IN_TRANSIT', $leg2->fresh()->status);
        $this->assertEquals($frontComp->id, $leg2->fresh()->reefer_compartment_id);
    }
}
