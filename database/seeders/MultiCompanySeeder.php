<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Services\Company\UserRoleCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;

class MultiCompanySeeder extends Seeder
{
    public function run(): void
    {
        $allModules = ['dashboard', 'deliveries', 'fleet_hr', 'master_data', 'incident_audit', 'settings'];

        $marka = Company::updateOrCreate(
            ['code' => 'MRK'],
            [
                'name' => 'PT Marka Logistik Indonesia',
                'industry_profile' => 'THREE_PL_CONTRACT',
                'app_blueprint_code' => 'APP_3PL_UNIVERSAL',
                'has_bsp_integration' => true,
                'email' => 'ops@markalogistik.co.id',
                'phone' => '021-88991100',
                'address' => 'Kawasan Industri Sunter & Semarang Hub',
                'is_active' => true,
                'enabled_modules' => $allModules,
                'departments' => [
                    'Operasional & Dispatch',
                    'Fleet & Maintenance',
                    'Safety & SQ Compliance',
                    'Finance & Billing',
                ],
                'divisions' => [
                    'Divisi Car Carrier Jawa',
                    'Divisi FTL & Charter',
                    'Divisi Hub & Relay Point',
                ],
            ]
        );

        $sinergi = Company::updateOrCreate(
            ['code' => 'SMA'],
            [
                'name' => 'PT Sinergi Muda Arsa',
                'industry_profile' => 'FTL_TRUCKING',
                'app_blueprint_code' => 'APP_WAREHOUSE_DIST',
                'has_bsp_integration' => false,
                'email' => 'admin@sinergimudaarsa.co.id',
                'phone' => '021-77889900',
                'address' => 'Jl. Jend. Sudirman Kav. 52, Jakarta Selatan',
                'is_active' => true,
                'enabled_modules' => $allModules,
                'departments' => [
                    'Operasional & Dispatch',
                    'Fleet & Maintenance',
                    'Finance & Cost Center',
                    'HR & General Affairs',
                ],
                'divisions' => [
                    'Divisi Logistik Reguler',
                    'Divisi Distribusi FMCG',
                    'Divisi Warehouse & e-POD',
                ],
            ]
        );

        $companyAdminRole = Role::firstOrCreate(['name' => 'company admin', 'guard_name' => 'web']);
        $allPerms = Permission::pluck('name')->toArray();
        if (!empty($allPerms)) {
            $companyAdminRole->syncPermissions($allPerms);
        }

        // Ensure Super Admin users are classified as beyond_company (not bound to any single company)
        User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['super admin', 'Marka Logistik Superadmin', 'BSP Superadmin']);
        })->update([
            'user_scope' => User::SCOPE_BEYOND_COMPANY,
            'company_id' => null,
            'is_company_admin' => false,
        ]);

        // Assign default company only to in_company users without company_id
        User::inCompany()->whereNull('company_id')->update([
            'user_scope' => User::SCOPE_IN_COMPANY,
            'company_id' => $marka->id,
            'department' => 'Operasional & Dispatch',
            'division' => 'Divisi Car Carrier Jawa',
        ]);

        foreach (['deliveries', 'trailers', 'drivers', 'location_pools'] as $tbl) {
            DB::table($tbl)->whereNull('company_id')->update(['company_id' => $marka->id]);
        }

        // Create dedicated Company Admin for PT Marka Logistik Indonesia
        $adminMarka = User::updateOrCreate(
            ['email' => 'admin.marka@marka.id'],
            [
                'name' => 'Admin PT Marka Logistik',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'company_id' => $marka->id,
                'is_company_admin' => true,
                'department' => 'Operasional & Dispatch',
                'division' => 'Divisi Car Carrier Jawa',
                'allowed_modules' => $allModules,
            ]
        );
        $adminMarka->syncRoles(['company admin']);

        // Create dedicated Company Admin for PT Sinergi Muda Arsa (matching user's screenshot!)
        $adminSinergi = User::updateOrCreate(
            ['email' => 'admin.sinergi@marka.id'],
            [
                'name' => 'Laode Fahmi Hidayat',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'company_id' => $sinergi->id,
                'is_company_admin' => true,
                'department' => 'Operasional & Dispatch',
                'division' => 'Divisi Logistik Reguler',
                'allowed_modules' => $allModules,
            ]
        );
        $adminSinergi->syncRoles(['company admin']);

        // Create sample team members under PT Sinergi Muda Arsa
        $teamMembers = [
            ['name' => 'Arof Fudding', 'email' => 'arof@arsalynk.com', 'dept' => 'Finance & Cost Center', 'div' => 'Divisi Logistik Reguler', 'role' => 'admin planner', 'modules' => ['dashboard', 'deliveries', 'master_data']],
            ['name' => 'Jundy Isham Izzudin', 'email' => 'jundy@arsalynk.com', 'dept' => 'Operasional & Dispatch', 'div' => 'Divisi Distribusi FMCG', 'role' => 'admin on-road monitoring', 'modules' => ['dashboard', 'deliveries', 'fleet_hr', 'incident_audit']],
            ['name' => 'Rizky Pratama', 'email' => 'rizky@arsalynk.com', 'dept' => 'Fleet & Maintenance', 'div' => 'Divisi Warehouse & e-POD', 'role' => 'coordinator area loading', 'modules' => ['deliveries', 'fleet_hr']],
        ];

        foreach ($teamMembers as $tm) {
            $u = User::updateOrCreate(
                ['email' => $tm['email']],
                [
                    'name' => $tm['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'company_id' => $sinergi->id,
                    'is_company_admin' => false,
                    'department' => $tm['dept'],
                    'division' => $tm['div'],
                    'allowed_modules' => $tm['modules'],
                ]
            );
            if (Role::where('name', $tm['role'])->exists()) {
                $u->syncRoles([$tm['role']]);
            }
        }

        // Seed dedicated Armada, Driver & Delivery for PT Sinergi Muda Arsa (Tenant #2)
        $sampleTrailer = \App\Models\Trailer::withoutGlobalScopes()->first();
        $smaTrailer = \App\Models\Trailer::withoutGlobalScopes()->where('plate_number', 'B 9821 SMA')->first();
        if (!$smaTrailer && $sampleTrailer) {
            $smaTrailer = $sampleTrailer->replicate();
            $smaTrailer->company_id = $sinergi->id;
            $smaTrailer->plate_number = 'B 9821 SMA';
            $smaTrailer->name = 'Sinergi FTL Wingbox 01';
            $smaTrailer->type = 'semi-trailer';
            $smaTrailer->is_active = true;
            $smaTrailer->is_working = true;
            $smaTrailer->operational_status = 'on_trip';
            $smaTrailer->save();
        }

        $smaDriverUser = User::updateOrCreate(
            ['email' => 'driver.sinergi@marka.id'],
            [
                'name' => 'Budi Santoso (Driver SMA)',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'company_id' => $sinergi->id,
                'department' => 'Operasional & Dispatch',
                'division' => 'Divisi Logistik Reguler',
            ]
        );
        $smaDriverUser->syncRoles(['driver']);

        $sampleDriver = \App\Models\Driver::withoutGlobalScopes()->first();
        $smaDriver = \App\Models\Driver::withoutGlobalScopes()->where('user_id', $smaDriverUser->id)->first();
        if (!$smaDriver && $sampleDriver) {
            $smaDriver = $sampleDriver->replicate();
            $smaDriver->user_id = $smaDriverUser->id;
            $smaDriver->company_id = $sinergi->id;
            $smaDriver->name = 'Budi Santoso (Driver SMA)';
            $smaDriver->license_number = 'SIM-B2-SMA-9901';
            $smaDriver->is_active_work = true;
            $smaDriver->save();
        }

        $smaDelivery = \App\Models\Delivery::withoutGlobalScopes()->updateOrCreate(
            ['delivery_number' => 'SMA-FTL-202611-001'],
            [
                'company_id' => $sinergi->id,
                'trailer_id' => $smaTrailer->id,
                'driver_id' => $smaDriver->id,
                'delivery_date' => now()->format('Y-m-d H:i:s'),
                'start_date' => now()->format('Y-m-d H:i:s'),
                'destionation_loading_id' => 5,
                'estimation_to_loading' => now()->addHours(4)->format('Y-m-d H:i:s'),
                'destionation_unloading_id' => 11,
                'status' => 'on_the_way',
                'operation_profile' => 'FTL_TRUCKING',
                'operation_profile_code' => 'FTL_TRUCKING',
                'trip_type' => 'one_way',
                'created_by' => $adminSinergi->id,
            ]
        );

        // Seed dedicated Customers, Cargos & Incident Report for PT Sinergi Muda Arsa (Tenant #2)
        if (\Illuminate\Support\Facades\Schema::hasTable('customers')) {
            DB::table('customers')->updateOrInsert(
                ['customer_code' => 'CUST-SMA-01'],
                [
                    'company_id' => $sinergi->id,
                    'name' => 'PT Nusantara Retail Distribusi (Klien Sinergi)',
                    'contact_person' => 'Hendra Wijaya',
                    'phone' => '021-5501928',
                    'email' => 'supplychain@nusantararetail.co.id',
                    'city' => 'Jakarta Selatan',
                    'address' => 'Kawasan Pergudangan Cilandak Blok B2',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('cargos')) {
            DB::table('cargos')->updateOrInsert(
                ['cargo_code' => 'CRG-SMA-101'],
                [
                    'company_id' => $sinergi->id,
                    'name' => 'Palet FMCG & Consumer Goods',
                    'category' => 'FTL Wingbox Cargo',
                    'handling_type' => 'Forklift & Dry Box',
                    'description' => 'Muatan palet kardus FMCG khusus kontrak PT Sinergi Muda Arsa',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $sampleIncident = \App\Models\IncidentReport::withoutGlobalScopes()->first();
        $smaIncident = \App\Models\IncidentReport::withoutGlobalScopes()
            ->where('title', 'Antrean Bongkar Muat Gudang FMCG (Sinergi Muda Arsa)')
            ->first();
        if (!$smaIncident && $sampleIncident) {
            $smaIncident = $sampleIncident->replicate();
            $smaIncident->company_id = $sinergi->id;
            $smaIncident->delivery_id = $smaDelivery->id;
            $smaIncident->trailer_id = $smaTrailer->id;
            $smaIncident->title = 'Antrean Bongkar Muat Gudang FMCG (Sinergi Muda Arsa)';
            $smaIncident->type = 'general';
            $smaIncident->status = 'open';
            $smaIncident->resolved_at = null;
            $smaIncident->created_by = $smaDriverUser->id;
            $smaIncident->save();
        }

        // Company #3: PT Segar Pangan Nusantara (APP_COLD_CHAIN_FOOD)
        $food = Company::updateOrCreate(
            ['code' => 'FOOD'],
            [
                'name' => 'PT Segar Pangan Nusantara',
                'industry_profile' => 'COLD_CHAIN',
                'app_blueprint_code' => 'APP_COLD_CHAIN_FOOD',
                'has_bsp_integration' => false,
                'email' => 'ops@segarfood.co.id',
                'phone' => '021-88001122',
                'address' => 'Kawasan Cold Storage Marunda Blok C4, Jakarta Utara',
                'is_active' => true,
                'enabled_modules' => $allModules,
                'departments' => ['Cold Storage & QC', 'Distribusi Rantai Dingin', 'Food Safety'],
                'divisions' => ['Divisi Frozen Protein', 'Divisi Fresh Dairy & Produce'],
            ]
        );

        $adminFood = User::updateOrCreate(
            ['email' => 'admin.food@marka.id'],
            [
                'name' => 'Siti Rahma (Cold Chain Admin)',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'company_id' => $food->id,
                'is_company_admin' => true,
                'department' => 'Cold Storage & QC',
                'division' => 'Divisi Frozen Protein',
                'allowed_modules' => $allModules,
            ]
        );
        $adminFood->syncRoles(['company admin']);

        // Seed Use Case actors for PT Segar Pangan Nusantara (APP_COLD_CHAIN_FOOD)
        $foodActors = [
            [
                'email' => 'qa.food@marka.id',
                'name' => 'Dr. Nadia Putri (QA/QC & CAPA Officer)',
                'role' => 'cold chain qa officer',
                'dept' => 'Food Safety',
                'div' => 'Divisi Frozen Protein',
            ],
            [
                'email' => 'operator.food@marka.id',
                'name' => 'Rendi Kurniawan (Cold Storage Operator)',
                'role' => 'cold storage operator',
                'dept' => 'Cold Storage & QC',
                'div' => 'Divisi Fresh Dairy & Produce',
            ],
            [
                'email' => 'driver.food@marka.id',
                'name' => 'Hendra Saputra (Driver Reefer FOOD)',
                'role' => 'driver',
                'dept' => 'Distribusi Rantai Dingin',
                'div' => 'Divisi Frozen Protein',
            ],
        ];
        foreach ($foodActors as $actor) {
            $u = User::updateOrCreate(
                ['email' => $actor['email']],
                [
                    'name' => $actor['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'company_id' => $food->id,
                    'is_company_admin' => false,
                    'department' => $actor['dept'],
                    'division' => $actor['div'],
                    'allowed_modules' => UserRoleCatalog::defaultAllowedModulesForRoles([$actor['role']]),
                ]
            );
            if (Role::where('name', $actor['role'])->exists()) {
                $u->syncRoles([$actor['role']]);
            }
        }

        // Remove legacy Company #4 (CORP / APP_CORPORATE_ASSET) if it exists from earlier seeds
        User::where('email', 'admin.corp@marka.id')->forceDelete();
        \App\Models\Movement\MovementOrder::withoutGlobalScopes()->where('movement_number', 'AST-CORP-202611-001')->delete();
        Company::where('code', 'CORP')->delete();

        // Seed sample MovementOrders for MRK (3PL Universal), SMA (Warehouse), and FOOD (Cold Chain)
        $p3pl = \App\Models\Movement\MovementProfile::where('code', 'YARD_MOVEMENT')->first()
            ?? \App\Models\Movement\MovementProfile::where('code', 'INTER_WAREHOUSE_TRANSFER')->first();
        $pWh = \App\Models\Movement\MovementProfile::where('code', 'INTER_WAREHOUSE_TRANSFER')->first();
        $pCold = \App\Models\Movement\MovementProfile::where('code', 'COLD_CHAIN_FOOD_TRANSFER')->first();

        if ($p3pl && !\App\Models\Movement\MovementOrder::withoutGlobalScopes()->where('movement_number', 'SPM-MRK-202611-001')->exists()) {
            $mo3pl = \App\Models\Movement\MovementOrder::withoutGlobalScopes()->create([
                'company_id' => $marka->id,
                'movement_number' => 'SPM-MRK-202611-001',
                'movement_profile_id' => $p3pl->id,
                'source_doc_type' => 'SPM',
                'source_doc_number' => 'SPM-3PL-2026-001',
                'origin_label' => 'Depo Kontainer Tanjung Priok',
                'destination_label' => 'DC Cikarang / Tanjung Perak',
                'sender_name' => 'Admin PT Marka Logistik',
                'current_custodian_name' => 'Armada Trailer MRK-01',
                'recipient_name' => 'Gate Supervisor Cikarang',
                'planned_dispatch_at' => now()->subHours(4),
                'planned_arrival_at' => now()->addHours(5),
                'lifecycle_status' => 'IN_TRANSIT',
                'transport_status' => 'IN_TRANSIT',
                'condition_status' => 'NORMAL',
                'resolution_status' => 'OPEN',
            ]);
            \App\Models\Movement\MovementItem::withoutGlobalScopes()->create([
                'company_id' => $marka->id,
                'movement_order_id' => $mo3pl->id,
                'item_type' => 'CONTAINER',
                'item_code' => 'MRKU-408812-0',
                'item_name' => 'Kontainer 40ft High Cube (Port Hauling)',
                'uom' => 'CONT',
                'planned_qty' => 1,
                'dispatched_qty' => 1,
            ]);
        }

        if ($pWh && !\App\Models\Movement\MovementOrder::withoutGlobalScopes()->where('movement_number', 'STO-SMA-202611-001')->exists()) {
            $moWh = \App\Models\Movement\MovementOrder::withoutGlobalScopes()->create([
                'company_id' => $sinergi->id,
                'movement_number' => 'STO-SMA-202611-001',
                'movement_profile_id' => $pWh->id,
                'source_doc_type' => 'STO',
                'source_doc_number' => 'STO-2026-881',
                'origin_label' => 'DC Cikarang Blok A',
                'destination_label' => 'Hub Surabaya Rungkut',
                'sender_name' => 'Laode Fahmi Hidayat',
                'current_custodian_name' => 'Budi Santoso (Driver SMA)',
                'recipient_name' => 'Kepala Gudang Surabaya',
                'planned_dispatch_at' => now()->subHours(5),
                'planned_arrival_at' => now()->addHours(7),
                'lifecycle_status' => 'IN_TRANSIT',
                'transport_status' => 'IN_TRANSIT',
                'condition_status' => 'NORMAL',
                'resolution_status' => 'OPEN',
            ]);
            \App\Models\Movement\MovementItem::withoutGlobalScopes()->create([
                'company_id' => $sinergi->id,
                'movement_order_id' => $moWh->id,
                'item_type' => 'SKU',
                'item_code' => 'SKU-FMCG-001',
                'item_name' => 'Karton Minuman Isotonik 24x350ml',
                'uom' => 'CARTON',
                'planned_qty' => 250,
                'dispatched_qty' => 250,
            ]);
        }

        if ($pCold && !\App\Models\Movement\MovementOrder::withoutGlobalScopes()->where('movement_number', 'CLD-FOOD-202611-001')->exists()) {
            $moCold = \App\Models\Movement\MovementOrder::withoutGlobalScopes()->create([
                'company_id' => $food->id,
                'movement_number' => 'CLD-FOOD-202611-001',
                'movement_profile_id' => $pCold->id,
                'source_doc_type' => 'DO',
                'source_doc_number' => 'DO-COLD-1102',
                'origin_label' => 'Cold Storage Marunda (-18°C)',
                'destination_label' => 'Central Kitchen Bandung',
                'sender_name' => 'Siti Rahma',
                'current_custodian_name' => 'Reefer Fleet #04',
                'recipient_name' => 'Chef QC Bandung',
                'planned_dispatch_at' => now()->subHours(2),
                'planned_arrival_at' => now()->addHours(3),
                'lifecycle_status' => 'IN_TRANSIT',
                'transport_status' => 'IN_TRANSIT',
                'condition_status' => 'NORMAL',
                'resolution_status' => 'OPEN',
                'domain_attributes' => ['min_temp_c' => -22, 'max_temp_c' => -15],
            ]);
            \App\Models\Movement\MovementItem::withoutGlobalScopes()->create([
                'company_id' => $food->id,
                'movement_order_id' => $moCold->id,
                'item_type' => 'BATCH',
                'item_code' => 'BEEF-WAGYU-A5',
                'item_name' => 'Daging Sapi Beku Slice (FEFO)',
                'uom' => 'KG',
                'planned_qty' => 400,
                'dispatched_qty' => 400,
                'batch_lot_number' => 'LOT-2026-11A',
                'expired_at' => now()->addDays(14),
            ]);
            \App\Models\Movement\MovementTelemetryLog::withoutGlobalScopes()->create([
                'company_id' => $food->id,
                'movement_order_id' => $moCold->id,
                'sensor_id' => 'REEFER-IOT-04',
                'temperature_c' => -18.4,
                'humidity_pct' => 65.0,
                'door_open' => false,
                'is_excursion' => false,
                'recorded_at' => now()->subMinutes(15),
            ]);
        }

        // Company #4: PT Jasa Berdikari Logistics Tbk (LAJU) — APP_CORPORATE_ASSET
        $laju = Company::updateOrCreate(
            ['code' => 'LAJU'],
            [
                'name' => 'PT Jasa Berdikari Logistics Tbk (LAJU)',
                'industry_profile' => 'CORPORATE_ASSET',
                'app_blueprint_code' => 'APP_CORPORATE_ASSET',
                'has_bsp_integration' => false,
                'email' => 'ops@berdikarilogistics.co.id',
                'phone' => '021-55778899',
                'address' => 'Jl. Raya Serang KM 12, Tangerang, Banten',
                'is_active' => true,
                'enabled_modules' => $allModules,
                'departments' => [
                    'Operasional Dedicated',
                    'EV & Fleet Management',
                    'BAST & SLA Compliance',
                    'Finance & Settlement',
                ],
                'divisions' => [
                    'Divisi Dedicated Retail B2B',
                    'Divisi Green EV Fleet',
                    'Divisi Project & Asset Logistics',
                ],
            ]
        );

        $adminLaju = User::updateOrCreate(
            ['email' => 'admin.laju@marka.id'],
            [
                'name' => 'Admin Dedicated LAJU',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'company_id' => $laju->id,
                'is_company_admin' => true,
                'department' => 'Operasional Dedicated',
                'division' => 'Divisi Dedicated Retail B2B',
                'allowed_modules' => $allModules,
            ]
        );
        $adminLaju->syncRoles(['company admin']);

        // Seed Use Case actors for PT Jasa Berdikari Logistics Tbk (APP_CORPORATE_ASSET)
        $lajuActors = [
            [
                'email' => 'dispatcher.laju@marka.id',
                'name' => 'Dimas Prasetyo (Dedicated Fleet Dispatcher)',
                'role' => 'dedicated fleet dispatcher',
                'dept' => 'Operasional Dedicated',
                'div' => 'Divisi Dedicated Retail B2B',
            ],
            [
                'email' => 'finance.laju@marka.id',
                'name' => 'Sari Wulandari (Finance & OCR Officer)',
                'role' => 'finance ocr officer',
                'dept' => 'Finance & Settlement',
                'div' => 'Divisi Dedicated Retail B2B',
            ],
            [
                'email' => 'monitoring.laju@marka.id',
                'name' => 'Bagus Setiawan (Control Tower SLA)',
                'role' => 'admin on-road monitoring',
                'dept' => 'BAST & SLA Compliance',
                'div' => 'Divisi Green EV Fleet',
            ],
            [
                'email' => 'driver.laju@marka.id',
                'name' => 'Fajar Nugroho (Driver Dedicated EV LAJU)',
                'role' => 'driver',
                'dept' => 'EV & Fleet Management',
                'div' => 'Divisi Green EV Fleet',
            ],
        ];
        foreach ($lajuActors as $actor) {
            $u = User::updateOrCreate(
                ['email' => $actor['email']],
                [
                    'name' => $actor['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'company_id' => $laju->id,
                    'is_company_admin' => false,
                    'department' => $actor['dept'],
                    'division' => $actor['div'],
                    'allowed_modules' => UserRoleCatalog::defaultAllowedModulesForRoles([$actor['role']]),
                ]
            );
            if (Role::where('name', $actor['role'])->exists()) {
                $u->syncRoles([$actor['role']]);
            }
        }

        // 3 LocationPool for LAJU
        $lajuPools = [
            [
                'name' => 'Hub Dedicated Tangerang',
                'code' => 'LAJU-TNG',
                'type_area' => 'Garasi',
                'pool_type' => 'keberangkatan',
                'latitude' => '-6.178306',
                'longitude' => '106.631889',
            ],
            [
                'name' => 'DC Alfamidi Cikarang',
                'code' => 'LAJU-CKR',
                'type_area' => 'Unloading',
                'pool_type' => 'unloading',
                'latitude' => '-6.291240',
                'longitude' => '107.147120',
            ],
            [
                'name' => 'Hub EV Kendari',
                'code' => 'LAJU-KDI',
                'type_area' => 'Loading',
                'pool_type' => 'loading',
                'latitude' => '-3.998460',
                'longitude' => '122.512970',
            ],
        ];
        foreach ($lajuPools as $poolData) {
            \App\Models\LocationPool::withoutGlobalScopes()->updateOrCreate(
                ['company_id' => $laju->id, 'name' => $poolData['name']],
                array_merge($poolData, ['company_id' => $laju->id, 'is_active' => true])
            );
        }

        // 2 Trailers for LAJU (1 EV Truck + 1 Wingbox Dedicated)
        if ($sampleTrailer) {
            $lajuEv = \App\Models\Trailer::withoutGlobalScopes()
                ->where('company_id', $laju->id)
                ->where('plate_number', 'B 9501 EVC')
                ->first();
            if (!$lajuEv) {
                $lajuEv = $sampleTrailer->replicate();
                $lajuEv->company_id = $laju->id;
                $lajuEv->plate_number = 'B 9501 EVC';
                $lajuEv->name = 'EV Truck Dedicated LAJU 01';
                $lajuEv->type = 'semi-trailer';
                $lajuEv->is_active = true;
                $lajuEv->is_working = true;
                $lajuEv->operational_status = 'ready';
                $lajuEv->save();
            }

            $lajuWingbox = \App\Models\Trailer::withoutGlobalScopes()
                ->where('company_id', $laju->id)
                ->where('plate_number', 'B 9502 LJU')
                ->first();
            if (!$lajuWingbox) {
                $lajuWingbox = $sampleTrailer->replicate();
                $lajuWingbox->company_id = $laju->id;
                $lajuWingbox->plate_number = 'B 9502 LJU';
                $lajuWingbox->name = 'Wingbox Dedicated LAJU 02';
                $lajuWingbox->type = 'semi-trailer';
                $lajuWingbox->is_active = true;
                $lajuWingbox->is_working = true;
                $lajuWingbox->operational_status = 'ready';
                $lajuWingbox->save();
            }
        }

        // 2 Drivers for LAJU
        $lajuDrivers = [
            ['email' => 'driver1.laju@marka.id', 'name' => 'Agus Pratama (Driver EV LAJU)', 'license' => 'SIM-B2-LJU-001'],
            ['email' => 'driver2.laju@marka.id', 'name' => 'Rizky Ramadhan (Driver Wingbox LAJU)', 'license' => 'SIM-B2-LJU-002'],
        ];
        foreach ($lajuDrivers as $drvData) {
            $drvUser = User::updateOrCreate(
                ['email' => $drvData['email']],
                [
                    'name' => $drvData['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'company_id' => $laju->id,
                    'department' => 'Operasional Dedicated',
                    'division' => 'Divisi Dedicated Retail B2B',
                ]
            );
            $drvUser->syncRoles(['driver']);

            $drvRecord = \App\Models\Driver::withoutGlobalScopes()->where('user_id', $drvUser->id)->first();
            if (!$drvRecord && $sampleDriver) {
                $drvRecord = $sampleDriver->replicate();
                $drvRecord->user_id = $drvUser->id;
                $drvRecord->company_id = $laju->id;
                $drvRecord->name = $drvData['name'];
                $drvRecord->license_number = $drvData['license'];
                $drvRecord->is_active_work = true;
                $drvRecord->save();
            }
        }

        // 1 Completed MovementOrder + BAST CustodyLog + Resolved MovementException for LAJU
        $pLaju = \App\Models\Movement\MovementProfile::where('code', 'COMPANY_ASSET_TRANSFER')->first()
            ?? \App\Models\Movement\MovementProfile::where('code', 'WAREHOUSE_TO_STORE')->first()
            ?? $pWh;

        if ($pLaju && !\App\Models\Movement\MovementOrder::withoutGlobalScopes()->where('movement_number', 'DED-LAJU-202611-001')->exists()) {
            $moLaju = \App\Models\Movement\MovementOrder::withoutGlobalScopes()->create([
                'company_id' => $laju->id,
                'movement_number' => 'DED-LAJU-202611-001',
                'movement_profile_id' => $pLaju->id,
                'domain_category' => 'CORPORATE_ASSET',
                'source_doc_type' => 'BAST',
                'source_doc_number' => 'BAST-LJU-2026-001',
                'origin_label' => 'Hub Dedicated Tangerang',
                'destination_label' => 'DC Alfamidi Cikarang',
                'sender_name' => 'Admin Dedicated LAJU',
                'current_custodian_name' => 'Kepala DC Alfamidi Cikarang',
                'recipient_name' => 'Kepala DC Alfamidi Cikarang',
                'planned_dispatch_at' => now()->subDays(1)->subHours(6),
                'actual_dispatch_at' => now()->subDays(1)->subHours(6),
                'planned_arrival_at' => now()->subDays(1),
                'actual_arrival_at' => now()->subDays(1)->subMinutes(20),
                'actual_distance_km' => 78.5,
                'empty_distance_km' => 11.5,
                'actual_cost_idr' => 945000,
                'lifecycle_status' => 'COMPLETED',
                'transport_status' => 'ARRIVED',
                'condition_status' => 'NORMAL',
                'resolution_status' => 'MATCHED',
            ]);

            \App\Models\Movement\MovementItem::withoutGlobalScopes()->create([
                'company_id' => $laju->id,
                'movement_order_id' => $moLaju->id,
                'item_type' => 'ASSET',
                'item_code' => 'PALLET-B2B-001',
                'item_name' => 'Palet Distribusi Retail Dedicated (Kontrak LAJU)',
                'uom' => 'PALLET',
                'planned_qty' => 24,
                'dispatched_qty' => 24,
                'received_good_qty' => 24,
            ]);

            \App\Models\Movement\MovementCustodyLog::withoutGlobalScopes()->create([
                'company_id' => $laju->id,
                'movement_order_id' => $moLaju->id,
                'handoff_type' => 'BAST',
                'from_custodian_id' => $adminLaju->id,
                'from_custodian_name' => 'Agus Pratama (Driver EV LAJU)',
                'to_custodian_name' => 'Kepala DC Alfamidi Cikarang',
                'location_label' => 'DC Alfamidi Cikarang',
                'verification_method' => 'DIGITAL_SIGNATURE',
                'notes' => 'BAST 2-Pihak lengkap & e-POD terverifikasi tanpa selisih.',
                'handed_over_at' => now()->subDays(1)->subMinutes(15),
            ]);

            \App\Models\Movement\MovementException::withoutGlobalScopes()->create([
                'company_id' => $laju->id,
                'movement_order_id' => $moLaju->id,
                'exception_type' => 'ROUTE_DEVIATION',
                'severity' => 'MEDIUM',
                'status' => 'RESOLVED',
                'title' => 'Pengalihan Rute Tol Cikampek KM 28',
                'description' => 'Armada EV mengambil jalur alternatif karena rekayasa lalu lintas.',
                'root_cause' => 'Kemacetan proyek perbaikan jalan tol.',
                'reported_by' => $adminLaju->id,
                'resolved_by' => $adminLaju->id,
                'resolved_at' => now()->subDays(1)->subMinutes(10),
            ]);
        }
    }
}
