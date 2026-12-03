<?php

namespace Tests\Feature\ColdChain;

use App\Models\Movement\ColdChainShipment;
use App\Models\Movement\MovementOrder;
use App\Models\Movement\MovementProfile;
use App\Models\Movement\MovementTelemetryLog;
use App\Models\User;
use App\Services\ColdChain\ColdChainAuditPortalService;
use App\Services\Movement\MovementWorkflowService;
use Database\Seeders\ColdChainEnterpriseSeeder;
use Database\Seeders\CompanyAppBlueprintSeeder;
use Database\Seeders\MovementProfileSeeder;
use Database\Seeders\MultiCompanySeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ColdChainPhaseDTest extends TestCase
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

    public function test_publish_audit_portal_generates_token_and_verifies_sha256_integrity(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();
        $order = app(MovementWorkflowService::class)->createOrder([
            'movement_profile_id' => $coldProfile->id,
            'origin_label' => 'Cold Storage Marunda',
            'destination_label' => 'Apotek Kimia Farma Senayan',
            'domain_attributes' => ['min_temp_c' => 2.0, 'max_temp_c' => 8.0],
            'items' => [
                [
                    'item_code' => 'VAX-INSULIN-100',
                    'item_name' => 'Human Insulin 100IU',
                    'uom' => 'VIAL',
                    'planned_qty' => 50.0,
                ],
            ],
        ]);

        /** @var ColdChainShipment $shipment */
        $shipment = $order->coldChainShipment;
        $shipment->update([
            'min_temp_c' => 3.5,
            'max_temp_c' => 5.8,
            'mkt_celsius' => 4.6,
            'excursion_count' => 0,
            'cumulative_excursion_min' => 0.0,
        ]);

        // Rekam 2 log telemetri
        MovementTelemetryLog::create([
            'company_id' => $order->company_id,
            'movement_order_id' => $order->id,
            'sensor_id' => 'IOT-SEN-01',
            'temperature_c' => 4.2,
            'reading_stage' => 'IN_TRANSIT',
            'recorded_at' => now()->subMinutes(15),
        ]);
        MovementTelemetryLog::create([
            'company_id' => $order->company_id,
            'movement_order_id' => $order->id,
            'sensor_id' => 'IOT-SEN-01',
            'temperature_c' => 4.5,
            'reading_stage' => 'IN_TRANSIT',
            'recorded_at' => now()->subMinutes(5),
        ]);

        $service = app(ColdChainAuditPortalService::class);
        $published = $service->publishAuditPortal($shipment, validDays: 14);

        $this->assertNotEmpty($published->public_audit_token);
        $this->assertNotEmpty($published->certificate_number);
        $this->assertStringStartsWith('CDOB-', $published->certificate_number);
        $this->assertNotEmpty($published->audit_hash_sha256);
        $this->assertEquals(64, strlen($published->audit_hash_sha256));

        // 1. Verifikasi Integritas Data Valid
        $this->assertTrue($service->verifyIntegrity($published));

        // 2. Manipulasi data (tambahkan log suhu baru tanpa re-publish) -> harus gagal verifikasi anti-tamper
        MovementTelemetryLog::create([
            'company_id' => $order->company_id,
            'movement_order_id' => $order->id,
            'sensor_id' => 'IOT-SEN-01',
            'temperature_c' => 12.0,
            'reading_stage' => 'IN_TRANSIT',
            'is_excursion' => true,
            'recorded_at' => now(),
        ]);

        $this->assertFalse(
            $service->verifyIntegrity($published->fresh()),
            'Verifikasi integritas harus mengembalikan false jika telemetri berubah tanpa re-publish.'
        );
    }

    public function test_public_cold_audit_portal_accessible_without_auth_and_blocks_expired_tokens(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $this->actingAs($foodAdmin, 'web');

        $coldProfile = MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->firstOrFail();
        $order = app(MovementWorkflowService::class)->createOrder([
            'movement_profile_id' => $coldProfile->id,
            'origin_label' => 'Cold Storage Marunda',
            'destination_label' => 'RS Cipto Mangunkusumo Jakarta',
            'domain_attributes' => ['min_temp_c' => 2.0, 'max_temp_c' => 8.0],
            'items' => [
                [
                    'item_code' => 'BIO-SAMPLE-01',
                    'item_name' => 'Blood Plasma Sample',
                    'uom' => 'BAG',
                    'planned_qty' => 10.0,
                ],
            ],
        ]);

        /** @var ColdChainShipment $shipment */
        $shipment = $order->coldChainShipment;
        $shipment->update([
            'min_temp_c' => 2.8,
            'max_temp_c' => 4.5,
            'mkt_celsius' => 3.6,
        ]);

        MovementTelemetryLog::create([
            'company_id' => $order->company_id,
            'movement_order_id' => $order->id,
            'sensor_id' => 'IOT-SEN-02',
            'temperature_c' => 3.5,
            'reading_stage' => 'IN_TRANSIT',
            'recorded_at' => now()->subMinutes(10),
        ]);

        $service = app(ColdChainAuditPortalService::class);
        $published = $service->publishAuditPortal($shipment, validDays: 7);

        // Logout untuk memastikan akses publik tanpa auth (guest)
        auth()->logout();

        // 1. Akses portal publik valid dan integritas terverifikasi untuk guest
        $this->assertTrue($service->verifyIntegrity($published->fresh()), 'Integritas SHA-256 harus tetap valid saat diakses oleh tamu non-login.');
        $response = $this->get("/cold-audit/{$published->public_audit_token}");
        $response->assertStatus(200);
        $response->assertSee('Cold Chain Audit Portal');
        $response->assertSee('Integritas Data Terverifikasi');
        $response->assertSee('3.6'); // MKT
        $response->assertSee($published->certificate_number);

        // 2. Akses sertifikat cetak formal
        $certResponse = $this->get("/cold-audit/{$published->public_audit_token}/certificate");
        $certResponse->assertStatus(200);
        $certResponse->assertSee('CERTIFICATE OF TEMPERATURE COMPLIANCE');

        // 3. Token tidak ditemukan -> 404
        $notFoundResponse = $this->get('/cold-audit/INVALID-TOKEN-NON-EXISTENT-123456789');
        $notFoundResponse->assertStatus(404);

        // 4. Token kedaluwarsa -> 410
        $published->update(['public_audit_expires_at' => now()->subDay()]);
        $expiredResponse = $this->get("/cold-audit/{$published->public_audit_token}");
        $expiredResponse->assertStatus(410);
    }

    public function test_command_center_isolated_strictly_to_cold_chain_blueprint(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $mrkAdmin = User::where('email', 'admin.marka@marka.id')->firstOrFail();
        $smaAdmin = User::where('email', 'admin.sinergi@marka.id')->firstOrFail();

        // 1. Food Admin (APP_COLD_CHAIN_FOOD) -> 200 OK
        $this->actingAs($foodAdmin, 'web');
        $responseFood = $this->get('/admin/cold-chain/command-center');
        $responseFood->assertStatus(200);

        $feedFood = $this->getJson('/admin/cold-chain/command-center/feed');
        $feedFood->assertStatus(200);
        $feedFood->assertJsonPath('success', true);
        $this->assertArrayHasKey('stats', $feedFood->json('data'));

        // 2. 3PL Admin (APP_3PL_UNIVERSAL) -> 403 Forbidden
        $this->actingAs($mrkAdmin, 'web');
        $responseMrk = $this->get('/admin/cold-chain/command-center');
        $responseMrk->assertStatus(403);

        // 3. Warehouse Admin (APP_WAREHOUSE_DIST) -> 403 Forbidden
        $this->actingAs($smaAdmin, 'web');
        $responseSma = $this->get('/admin/cold-chain/command-center');
        $responseSma->assertStatus(403);
    }
}
