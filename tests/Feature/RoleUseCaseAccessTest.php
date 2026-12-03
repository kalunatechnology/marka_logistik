<?php

namespace Tests\Feature;

use App\Models\Movement\ColdChainShipment;
use App\Models\Movement\MovementOcrSettlement;
use App\Models\Movement\MovementOrder;
use App\Models\User;
use Database\Seeders\CompanyAppBlueprintSeeder;
use Database\Seeders\MultiCompanySeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RoleUseCaseAccessTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);
        $this->seed(CompanyAppBlueprintSeeder::class);
        $this->seed(MultiCompanySeeder::class);
    }

    public function test_cold_storage_operator_is_forbidden_from_recall_and_capa_disposition_while_qa_officer_is_allowed(): void
    {
        $operator = User::where('email', 'operator.food@marka.id')->firstOrFail();
        $qaOfficer = User::where('email', 'qa.food@marka.id')->firstOrFail();

        $foodOrder = MovementOrder::withoutGlobalScopes()
            ->where('company_id', $operator->company_id)
            ->firstOrFail();

        ColdChainShipment::withoutGlobalScopes()->firstOrCreate(
            ['movement_order_id' => $foodOrder->id],
            [
                'company_id' => $foodOrder->company_id,
                'cargo_category' => 'FROZEN_MEAT',
                'target_min_temp_c' => -22.0,
                'target_max_temp_c' => -15.0,
                'pre_cooling_verified' => true,
            ]
        );

        // 1. Cold Storage Operator ditolak (403) saat initiateRecall
        $this->actingAs($operator, 'web');
        $resRecallDenied = $this->postJson(route('cold-chain.recalls.initiate'), [
            'batch_lot_number' => 'LOT-2026-11A',
            'severity' => 'CLASS_I_CRITICAL',
            'reason' => 'Suhu excursion melebihi batas aman',
        ]);
        $resRecallDenied->assertStatus(403);

        // 2. Cold Storage Operator ditolak (403) saat recordDisposition
        $resCapaDenied = $this->postJson(route('cold-chain.shipments.capa-disposition', ['orderId' => $foodOrder->id]), [
            'decision' => 'QUARANTINE_HOLD',
            'root_cause_category' => 'REEFER_MECHANICAL',
            'root_cause_detail' => 'Kompresor reefer mengalami penurunan performa',
            'corrective_action' => 'Karantina sementara di chamber QC',
            'preventive_action' => 'Jadwalkan kalibrasi ulang unit reefer',
        ]);
        $resCapaDenied->assertStatus(403);

        // 3. Cold Chain QA Officer diizinkan (200)
        $this->actingAs($qaOfficer, 'web');
        $resRecallAllowed = $this->postJson(route('cold-chain.recalls.initiate'), [
            'batch_lot_number' => 'LOT-2026-11A',
            'severity' => 'CLASS_I_CRITICAL',
            'reason' => 'Suhu excursion melebihi batas aman',
        ]);
        $resRecallAllowed->assertStatus(200);

        $resCapaAllowed = $this->postJson(route('cold-chain.shipments.capa-disposition', ['orderId' => $foodOrder->id]), [
            'decision' => 'QUARANTINE_HOLD',
            'root_cause_category' => 'REEFER_MECHANICAL',
            'root_cause_detail' => 'Kompresor reefer mengalami penurunan performa',
            'corrective_action' => 'Karantina sementara di chamber QC',
            'preventive_action' => 'Jadwalkan kalibrasi ulang unit reefer',
        ]);
        $resCapaAllowed->assertStatus(200);
    }

    public function test_dedicated_fleet_dispatcher_is_forbidden_from_approve_ocr_ar_while_finance_ocr_officer_is_allowed(): void
    {
        $dispatcher = User::where('email', 'dispatcher.laju@marka.id')->firstOrFail();
        $financeOfficer = User::where('email', 'finance.laju@marka.id')->firstOrFail();

        $lajuOrder = MovementOrder::withoutGlobalScopes()
            ->where('company_id', $dispatcher->company_id)
            ->firstOrFail();

        MovementOcrSettlement::withoutGlobalScopes()->updateOrCreate(
            ['movement_order_id' => $lajuOrder->id],
            [
                'company_id' => $lajuOrder->company_id,
                'spm_number' => $lajuOrder->source_doc_number ?? 'BAST-LJU-2026-001',
                'voucher_allowance_idr' => 1000000,
                'actual_fuel_idr' => 600000,
                'actual_toll_idr' => 250000,
                'actual_other_idr' => 95000,
                'demurrage_detention_idr' => 0,
                'total_actual_cost_idr' => 945000,
                'status' => 'CASHIER_VERIFIED',
                'cashier_verified_by' => $financeOfficer->id,
                'cashier_verified_at' => now(),
            ]
        );

        // 1. Dedicated Fleet Dispatcher ditolak (403) saat approveOcrAr
        $this->actingAs($dispatcher, 'web');
        $resDenied = $this->postJson(route('movements.ocr.ar-approve', ['id' => $lajuOrder->id]), [
            'invoice_number' => 'INV-LAJU-2026-001',
        ]);
        $resDenied->assertStatus(403);

        // 2. Finance & OCR Officer diizinkan (200)
        $this->actingAs($financeOfficer, 'web');
        $resAllowed = $this->postJson(route('movements.ocr.ar-approve', ['id' => $lajuOrder->id]), [
            'invoice_number' => 'INV-LAJU-2026-001',
        ]);
        $resAllowed->assertStatus(200);
    }

    public function test_users_cannot_access_orders_from_other_companies(): void
    {
        $foodUser = User::where('email', 'qa.food@marka.id')->firstOrFail();
        $lajuUser = User::where('email', 'dispatcher.laju@marka.id')->firstOrFail();

        $foodOrder = MovementOrder::withoutGlobalScopes()
            ->where('company_id', $foodUser->company_id)
            ->firstOrFail();
        $lajuOrder = MovementOrder::withoutGlobalScopes()
            ->where('company_id', $lajuUser->company_id)
            ->firstOrFail();

        // User FOOD tidak dapat melihat order LAJU
        $this->actingAs($foodUser, 'web');
        $this->get(route('movements.show', ['id' => $lajuOrder->id]))->assertStatus(404);

        // User LAJU tidak dapat melihat order FOOD
        $this->actingAs($lajuUser, 'web');
        $this->get(route('movements.show', ['id' => $foodOrder->id]))->assertStatus(404);
    }

    public function test_qa_officer_can_publish_audit_portal_but_is_forbidden_from_tenant_and_user_management(): void
    {
        $operator = User::where('email', 'operator.food@marka.id')->firstOrFail();
        $qaOfficer = User::where('email', 'qa.food@marka.id')->firstOrFail();

        $foodOrder = MovementOrder::withoutGlobalScopes()
            ->where('company_id', $qaOfficer->company_id)
            ->firstOrFail();

        ColdChainShipment::withoutGlobalScopes()->firstOrCreate(
            ['movement_order_id' => $foodOrder->id],
            [
                'company_id' => $foodOrder->company_id,
                'cargo_category' => 'FROZEN_MEAT',
                'target_min_temp_c' => -22.0,
                'target_max_temp_c' => -15.0,
                'pre_cooling_verified' => true,
            ]
        );

        // Cold storage operator dilarang menerbitkan portal audit publik
        $this->actingAs($operator, 'web');
        $this->postJson(route('cold-chain.shipments.publish-audit-link', ['orderId' => $foodOrder->id]))
            ->assertStatus(403);

        // QA Officer diizinkan menerbitkan portal audit publik
        $this->actingAs($qaOfficer, 'web');
        $this->postJson(route('cold-chain.shipments.publish-audit-link', ['orderId' => $foodOrder->id]))
            ->assertStatus(200);

        // QA Officer dilarang mengakses manajemen perusahaan & manajemen user
        $this->get('/admin/companies')->assertStatus(403);
        $this->get('/admin/users')->assertStatus(403);
    }

    public function test_role_catalog_sanitizes_cross_category_roles(): void
    {
        $foodAdmin = User::where('email', 'admin.food@marka.id')->firstOrFail();
        $lajuAdmin = User::where('email', 'admin.laju@marka.id')->firstOrFail();

        $sanitizedForFood = \App\Services\Company\UserRoleCatalog::sanitizeInCompanyRoles(
            ['cold chain qa officer', 'finance ocr officer', 'dedicated fleet dispatcher'],
            $foodAdmin->company
        );
        $this->assertSame(['cold chain qa officer'], $sanitizedForFood);

        $sanitizedForLaju = \App\Services\Company\UserRoleCatalog::sanitizeInCompanyRoles(
            ['cold chain qa officer', 'finance ocr officer', 'dedicated fleet dispatcher'],
            $lajuAdmin->company
        );
        $this->assertSame(['finance ocr officer', 'dedicated fleet dispatcher'], $sanitizedForLaju);
    }
}
