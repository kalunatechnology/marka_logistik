<?php

namespace Tests\Feature\Movement;

use App\Models\Movement\MovementException;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementProfile;
use App\Models\User;
use App\Services\Movement\ControlTowerService;
use App\Services\Movement\ExceptionEscalationService;
use App\Services\Movement\MovementWorkflowService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ControlTowerAndReadinessTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CompanyAppBlueprintSeeder::class);
        $this->seed(\Database\Seeders\MovementProfileSeeder::class);
        $this->seed(\Database\Seeders\MultiCompanySeeder::class);
    }

    public function test_exception_resolve_requires_root_cause(): void
    {
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $this->actingAs($mrkAdmin, 'web');

        $tplProfile = MovementProfile::where('code', 'INTER_WAREHOUSE_TRANSFER')->firstOrFail();
        $order = app(MovementWorkflowService::class)->createOrder([
            'movement_profile_id' => $tplProfile->id,
            'origin_label' => 'Depo Tanjung Priok',
            'destination_label' => 'DC Cikarang',
            'items' => [
                [
                    'item_code' => 'TEST-01',
                    'item_name' => 'General Cargo',
                    'uom' => 'BOX',
                    'planned_qty' => 10,
                ],
            ],
        ]);

        $escalation = app(ExceptionEscalationService::class);
        $exception = $escalation->raise(
            $order,
            'LATE_DEPARTURE',
            'MEDIUM',
            'Truk belum berangkat dari gate',
            'Menunggu dokumen bea cukai'
        );

        // 1. Resolve tanpa root_cause atau < 5 karakter harus ditolak (422)
        $resFail = $this->postJson("/admin/movements/exceptions/{$exception->id}/resolve", [
            'root_cause' => '',
        ]);
        $resFail->assertStatus(422)
            ->assertJsonPath('meta.success', false);

        $resShort = $this->postJson("/admin/movements/exceptions/{$exception->id}/resolve", [
            'root_cause' => 'abc',
        ]);
        $resShort->assertStatus(422);

        // 2. Resolve dengan root_cause valid berhasil (200)
        $resSuccess = $this->postJson("/admin/movements/exceptions/{$exception->id}/resolve", [
            'root_cause' => 'Surat jalan terlambat dicetak oleh tim loket asal',
        ]);
        $resSuccess->assertOk()
            ->assertJsonPath('meta.success', true);

        $this->assertEquals('RESOLVED', $exception->fresh()->status);
        $this->assertNotNull($exception->fresh()->resolved_at);
        $this->assertEquals('Surat jalan terlambat dicetak oleh tim loket asal', $exception->fresh()->root_cause);
    }

    public function test_control_tower_assigns_green_yellow_and_red_signals_accurately(): void
    {
        $workflow = app(MovementWorkflowService::class);
        $towerService = app(ControlTowerService::class);

        // Skenario 1: Cold Chain Order dengan TEMP_EXCURSION -> RED
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();
        $coldOrder = $workflow->createOrder([
            'movement_profile_id' => $coldProfile->id,
            'origin_label' => 'Cold Storage Marunda',
            'destination_label' => 'DC Bandung',
            'domain_attributes' => ['min_temp_c' => -20, 'max_temp_c' => -15],
            'items' => [
                [
                    'item_code' => 'FROZEN-01',
                    'item_name' => 'Frozen Dory',
                    'uom' => 'KG',
                    'planned_qty' => 50,
                ],
            ],
        ]);

        app(ExceptionEscalationService::class)->raise(
            $coldOrder,
            'TEMP_EXCURSION',
            'CRITICAL',
            'Suhu ruang melebihi -15C',
            'Suhu terbaca -10C'
        );

        $coldTower = $towerService->buildForActiveCompany();
        $monitoredCold = collect($coldTower['monitored_orders'])->firstWhere('id', $coldOrder->id);
        $this->assertNotNull($monitoredCold);
        $this->assertEquals('RED', $monitoredCold['signal_color']);

        // Skenario 2: 3PL Order dengan free_time_expires_at 6 jam lagi -> YELLOW; jika lewat -> RED
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $this->actingAs($mrkAdmin, 'web');

        $tplProfile = MovementProfile::where('code', 'INTER_WAREHOUSE_TRANSFER')->firstOrFail();
        $tplOrder = $workflow->createOrder([
            'movement_profile_id' => $tplProfile->id,
            'origin_label' => 'Depo Tanjung Priok',
            'destination_label' => 'Pabrik Karawang',
            'items' => [
                [
                    'item_code' => 'CONT-01',
                    'item_name' => 'Container Cargo',
                    'uom' => 'CNTR',
                    'planned_qty' => 1,
                ],
            ],
        ]);

        // Set free_time 6 jam dari sekarang -> YELLOW
        $tplOrder->update([
            'free_time_expires_at' => now()->addHours(6),
        ]);

        $tplTower1 = $towerService->buildForActiveCompany();
        $monitoredTpl1 = collect($tplTower1['monitored_orders'])->firstWhere('id', $tplOrder->id);
        $this->assertNotNull($monitoredTpl1);
        $this->assertEquals('YELLOW', $monitoredTpl1['signal_color']);

        // Set free_time 2 jam lalu (sudah lewat) -> RED
        $tplOrder->update([
            'free_time_expires_at' => now()->subHours(2),
        ]);

        $tplTower2 = $towerService->buildForActiveCompany();
        $monitoredTpl2 = collect($tplTower2['monitored_orders'])->firstWhere('id', $tplOrder->id);
        $this->assertNotNull($monitoredTpl2);
        $this->assertEquals('RED', $monitoredTpl2['signal_color']);

        // Skenario 3: Warehouse Order normal sesuai ETA -> GREEN
        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();
        $this->actingAs($smaAdmin, 'web');

        $whProfile = MovementProfile::where('code', 'INTERNAL_UNIT_TRANSFER')->firstOrFail();
        $whOrder = $workflow->createOrder([
            'movement_profile_id' => $whProfile->id,
            'origin_label' => 'Gudang Utama Cakung',
            'destination_label' => 'Toko Depok',
            'planned_arrival_at' => now()->addHours(12),
            'items' => [
                [
                    'item_code' => 'RETAIL-01',
                    'item_name' => 'Dry Snack Pack',
                    'uom' => 'CTN',
                    'planned_qty' => 100,
                ],
            ],
        ]);

        $whTower = $towerService->buildForActiveCompany();
        $monitoredWh = collect($whTower['monitored_orders'])->firstWhere('id', $whOrder->id);
        $this->assertNotNull($monitoredWh);
        $this->assertEquals('GREEN', $monitoredWh['signal_color']);
    }

    public function test_audit_readiness_command_passes_on_seeded_database(): void
    {
        $this->artisan('marka:audit-readiness')
            ->expectsOutputToContain('AUDIT BERHASIL: Sistem siap untuk operasional Go-Live.')
            ->assertExitCode(0);
    }
}
