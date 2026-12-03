<?php

namespace Tests\Feature\Movement;

use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementOutboxEvent;
use App\Models\Movement\MovementProfile;
use App\Models\User;
use App\Services\Movement\MovementWorkflowService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class EcosystemIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CompanyAppBlueprintSeeder::class);
        $this->seed(\Database\Seeders\MovementProfileSeeder::class);
        $this->seed(\Database\Seeders\MultiCompanySeeder::class);
    }

    public function test_api_v2_context_returns_company_blueprint_and_bsp_flag(): void
    {
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();

        $mrkToken = JWTAuth::fromUser($mrkAdmin);
        $smaToken = JWTAuth::fromUser($smaAdmin);
        $foodToken = JWTAuth::fromUser($foodAdmin);

        $this->withHeader('Authorization', 'Bearer ' . $mrkToken)
            ->getJson('/api/v2/context')
            ->assertOk()
            ->assertJsonPath('data.app_blueprint_code', 'APP_3PL_UNIVERSAL')
            ->assertJsonPath('meta.success', true);

        $this->withHeader('Authorization', 'Bearer ' . $smaToken)
            ->getJson('/api/v2/context')
            ->assertOk()
            ->assertJsonPath('data.app_blueprint_code', 'APP_WAREHOUSE_DIST');

        $this->withHeader('Authorization', 'Bearer ' . $foodToken)
            ->getJson('/api/v2/context')
            ->assertOk()
            ->assertJsonPath('data.app_blueprint_code', 'APP_COLD_CHAIN_FOOD');
    }

    public function test_api_v2_checkpoint_and_epod_respect_domain_policies(): void
    {
        // 1. Cold Chain Order & Policy Checks
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();
        $workflow = app(MovementWorkflowService::class);

        $coldOrder = $workflow->createOrder([
            'movement_profile_id' => $coldProfile->id,
            'origin_label' => 'Cold Storage Marunda',
            'destination_label' => 'Central Kitchen Depok',
            'domain_attributes' => ['min_temp_c' => -22, 'max_temp_c' => -15],
            'items' => [
                [
                    'item_code' => 'CHILLED-01',
                    'item_name' => 'Frozen Fillet',
                    'uom' => 'KG',
                    'planned_qty' => 40,
                ],
            ],
        ]);

        $foodToken = JWTAuth::fromUser($foodAdmin);

        // Cold chain cannot access OCR expenses endpoint (403)
        $this->withHeader('Authorization', 'Bearer ' . $foodToken)
            ->postJson("/api/v2/movements/{$coldOrder->id}/ocr-expenses", [
                'fuel_cost_idr' => 150000,
            ])
            ->assertStatus(403);

        // Cold chain ePOD requires delivery_temp_c (422 if omitted)
        $this->withHeader('Authorization', 'Bearer ' . $foodToken)
            ->postJson("/api/v2/movements/{$coldOrder->id}/epod", [
                'to_custodian_name' => 'Receiver Depok',
            ])
            ->assertStatus(422);

        // Cold chain ePOD succeeds with delivery_temp_c & seal_intact
        $this->withHeader('Authorization', 'Bearer ' . $foodToken)
            ->postJson("/api/v2/movements/{$coldOrder->id}/epod", [
                'to_custodian_name' => 'Receiver Depok',
                'delivery_temp_c' => -18.5,
                'seal_intact' => true,
            ])
            ->assertOk()
            ->assertJsonPath('meta.success', true);

        // Cold chain IoT telemetry: rejects missing auth (401)
        auth('web')->logout();
        auth('api')->logout();
        $this->postJson('/api/v2/cold-chain/telemetry', [
            'movement_order_id' => $coldOrder->id,
            'sensor_id' => 'IOT-REEFER-01',
            'temperature_c' => -18.2,
        ])->assertStatus(401);

        // Cold chain IoT telemetry: accepts valid X-IoT-Token (200)
        config(['services.iot.telemetry_token' => 'secret-iot-token']);
        $this->withHeader('X-IoT-Token', 'secret-iot-token')
            ->postJson('/api/v2/cold-chain/telemetry', [
                'movement_order_id' => $coldOrder->id,
                'sensor_id' => 'IOT-REEFER-01',
                'temperature_c' => -18.2,
            ])
            ->assertOk()
            ->assertJsonPath('meta.success', true);

        // 2. 3PL Order & Policy Checks
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $this->actingAs($mrkAdmin, 'web');

        $tplProfile = MovementProfile::where('code', 'INTER_WAREHOUSE_TRANSFER')->firstOrFail();
        $tplOrder = $workflow->createOrder([
            'movement_profile_id' => $tplProfile->id,
            'origin_label' => 'Depo Tanjung Priok',
            'destination_label' => 'DC Bekasi',
            'items' => [
                [
                    'item_code' => 'CARGO-01',
                    'item_name' => 'Dry Pallet Cargo',
                    'uom' => 'PLT',
                    'planned_qty' => 10,
                ],
            ],
        ]);

        $mrkToken = JWTAuth::fromUser($mrkAdmin);

        // Checkpoint succeeds for 3PL
        $this->withHeader('Authorization', 'Bearer ' . $mrkToken)
            ->postJson("/api/v2/movements/{$tplOrder->id}/checkpoint", [
                'checkpoint_type' => 'ORIGIN_GATE_IN',
                'notes' => 'Gate-in verified via Driver App v2',
            ])
            ->assertOk()
            ->assertJsonPath('meta.success', true);

        // OCR expenses succeeds for 3PL
        $this->withHeader('Authorization', 'Bearer ' . $mrkToken)
            ->postJson("/api/v2/movements/{$tplOrder->id}/ocr-expenses", [
                'fuel_cost_idr' => 250000,
                'toll_cost_idr' => 75000,
            ])
            ->assertOk()
            ->assertJsonPath('meta.success', true);

        // Cold chain IoT telemetry rejects non-cold-chain order (422)
        $this->withHeader('X-IoT-Token', 'secret-iot-token')
            ->postJson('/api/v2/cold-chain/telemetry', [
                'movement_order_id' => $tplOrder->id,
                'sensor_id' => 'IOT-REEFER-01',
                'temperature_c' => 25.0,
            ])
            ->assertStatus(422);
    }

    public function test_tile38_webhook_rejects_unauthorized_requests(): void
    {
        config(['services.tile38.webhook_secret' => 'tile38-secret-123']);

        $this->postJson('/api/geofence/tile38-webhook', [
            'id' => 'TRUCK-01',
            'detect' => 'enter',
        ])->assertStatus(401);

        $this->withHeader('X-Webhook-Secret', 'wrong-secret')
            ->postJson('/api/geofence/tile38-webhook', [
                'id' => 'TRUCK-01',
                'detect' => 'enter',
            ])->assertStatus(401);

        $this->withHeader('X-Webhook-Secret', 'tile38-secret-123')
            ->postJson('/api/geofence/tile38-webhook', [
                'id' => 'TRUCK-01',
                'detect' => 'enter',
                'hook' => 'pool-gate',
            ])->assertOk();
    }

    public function test_outbox_dispatcher_command_handles_dry_run_and_http_dispatch(): void
    {
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $this->actingAs($mrkAdmin, 'web');

        $tplProfile = MovementProfile::where('code', 'INTER_WAREHOUSE_TRANSFER')->firstOrFail();
        $order = app(MovementWorkflowService::class)->createOrder([
            'movement_profile_id' => $tplProfile->id,
            'origin_label' => 'Depo Priok',
            'destination_label' => 'DC Cikarang',
            'items' => [
                [
                    'item_code' => 'BOX-01',
                    'item_name' => 'Carton Box',
                    'uom' => 'BOX',
                    'planned_qty' => 5,
                ],
            ],
        ]);

        $outbox = MovementOutboxEvent::create([
            'company_id' => $mrkAdmin->company_id,
            'movement_order_id' => $order->id,
            'event_type' => 'MOVEMENT_TEST_SYNC',
            'aggregate_type' => 'MovementOrder',
            'aggregate_id' => $order->id,
            'idempotency_key' => 'test-idemp-' . uniqid(),
            'payload' => ['movement_number' => $order->movement_number],
            'status' => 'PENDING',
            'retry_count' => 0,
        ]);

        config([
            'services.marka_erp.webhook_url' => 'https://erp.example.test/api/webhooks/movements',
            'services.marka_erp.api_key' => 'erp-test-key',
        ]);

        Http::fake([
            'https://erp.example.test/*' => Http::response(['status' => 'accepted'], 200),
        ]);

        // Dry run keeps PENDING and sends no HTTP requests
        $this->artisan('movements:dispatch-outbox', ['--dry-run' => true])
            ->assertExitCode(0);

        $this->assertEquals('PENDING', $outbox->fresh()->status);
        Http::assertNothingSent();

        // Real dispatch marks DISPATCHED and sends X-API-Key & X-Idempotency-Key
        $this->artisan('movements:dispatch-outbox', ['--limit' => 50])
            ->assertExitCode(0);

        $this->assertEquals('DISPATCHED', $outbox->fresh()->status);
        Http::assertSent(function ($request) use ($outbox) {
            return $request->url() === 'https://erp.example.test/api/webhooks/movements'
                && $request->hasHeader('X-API-Key', 'erp-test-key')
                && $request->hasHeader('X-Idempotency-Key', $outbox->idempotency_key);
        });
    }

    public function test_category_report_export_returns_domain_specific_columns(): void
    {
        // Cold Chain export
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');
        $coldRes = $this->get('/admin/movements/reports/export?range=30d&format=csv');
        $coldRes->assertOk();
        $coldCsv = $coldRes->streamedContent();
        $this->assertStringContainsString('Temp Regime', $coldCsv);
        $this->assertStringContainsString('FEFO Compliant', $coldCsv);
        $this->assertStringNotContainsString('EIR No', $coldCsv);

        // 3PL export
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $this->actingAs($mrkAdmin, 'web');
        $tplRes = $this->get('/admin/movements/reports/export?range=30d&format=csv');
        $tplRes->assertOk();
        $tplCsv = $tplRes->streamedContent();
        $this->assertStringContainsString('SPM/Source Doc', $tplCsv);
        $this->assertStringContainsString('EIR No', $tplCsv);
        $this->assertStringNotContainsString('Temp Regime', $tplCsv);

        // Warehouse Dist export
        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();
        $this->actingAs($smaAdmin, 'web');
        $whRes = $this->get('/admin/movements/reports/export?range=30d&format=csv');
        $whRes->assertOk();
        $whCsv = $whRes->streamedContent();
        $this->assertStringContainsString('Good Qty', $whCsv);
        $this->assertStringContainsString('Shortage Qty', $whCsv);
        $this->assertStringNotContainsString('Temp Regime', $whCsv);
    }
}
