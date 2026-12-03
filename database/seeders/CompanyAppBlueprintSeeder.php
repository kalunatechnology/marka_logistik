<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Movement\CompanyAppBlueprint;
use Illuminate\Database\Seeder;

class CompanyAppBlueprintSeeder extends Seeder
{
    public function run(): void
    {
        $blueprints = [
            [
                'code' => 'APP_3PL_UNIVERSAL',
                'name' => 'Universal 3PL & Multi-Modal Control Tower',
                'tagline' => 'Control Tower 3PL, Multimoda, Port Hauling, CFS & Depo Kontainer',
                'description' => 'Aplikasi inti 3PL & multimoda dengan kontrol dokumen SPM–MRC–DO–POD–OCR, state machine 15 status, pemantauan depo/gate turnaround, container dwell time, serta 32 KPI dasar + 5 KPI 3PL/Depo.',
                'default_dashboard_component' => 'MovementControlTowerDashboard',
                'uses_legacy_car_carrier_ui' => false,
                'uses_fleet_management' => true,
                'navigation_schema' => [
                    [
                        'key' => 'dashboard',
                        'label' => '3PL Control Tower',
                        'items' => [
                            ['text' => 'Dashboard 3PL Universal', 'url' => '/admin/dashboard', 'icon' => 'VDashboard'],
                            ['text' => 'Exception & Telemetry Tower', 'url' => '/admin/movements/control-tower', 'icon' => 'VCrash'],
                        ],
                    ],
                    [
                        'key' => 'deliveries',
                        'label' => 'Universal Movement Engine',
                        'items' => [
                            ['text' => 'Semua Order Perpindahan', 'url' => '/admin/movements', 'icon' => 'VDelivery'],
                            ['text' => 'Buat Perpindahan 3PL', 'url' => '/admin/movements/create', 'icon' => 'VApproval'],
                        ],
                    ],
                    [
                        'key' => 'fleet_hr',
                        'label' => 'Armada & Driver',
                        'items' => [
                            ['text' => 'Data Armada', 'url' => '/admin/trailers/trailer', 'icon' => 'VTrailer'],
                            ['text' => 'Data Driver', 'url' => '/admin/driver', 'icon' => 'VDriver'],
                        ],
                    ],
                    [
                        'key' => 'master_data',
                        'label' => 'Master Depo & Klien',
                        'items' => [
                            ['text' => 'Depo, Port & Hub Pool', 'url' => '/admin/location-pool', 'icon' => 'VMapsPin'],
                            ['text' => 'Pelanggan & Kontrak 3PL', 'url' => '/admin/data/pelanggan', 'icon' => 'VEmployee'],
                        ],
                    ],
                    [
                        'key' => 'settings',
                        'label' => 'Tata Kelola Tenant',
                        'items' => [
                            ['text' => 'Perusahaan & Akses Tim', 'url' => '/admin/companies', 'icon' => 'VSetting'],
                            ['text' => 'Manajemen User', 'url' => '/admin/users', 'icon' => 'VProfile'],
                        ],
                    ],
                ],
                'domain_vocabulary' => [
                    'movement_label' => 'Movement Order (SPM/DO)',
                    'movement_plural' => 'Universal Movement Orders',
                    'item_label' => 'Kontainer / Muatan / SKU',
                    'handoff_label' => 'Gate Check-in, e-POD & OCR',
                    'origin_label' => 'Depo / Port / Hub Asal',
                    'destination_label' => 'Gudang / Port / Tujuan',
                    'custodian_label' => 'PIC Operasional / Driver',
                    'create_cta' => '+ Buat Movement Order',
                ],
                'enabled_movement_profile_codes' => [
                    'INTER_WAREHOUSE_TRANSFER',
                    'CROSS_DOCKING',
                    'YARD_MOVEMENT',
                    'WAREHOUSE_TO_STORE',
                    'CUSTOMER_LAST_MILE',
                    'RTI_PALLET_POOLING',
                    'REVERSE_RMA_RETURN',
                ],
                'kpi_widgets' => [
                    ['key' => 'fleet_availability', 'label' => 'Fleet Availability (%)'],
                    ['key' => 'otif_rate', 'label' => 'On-Time In-Full (OTIF)'],
                    ['key' => 'empty_miles_pct', 'label' => 'Empty Miles (%)'],
                    ['key' => 'depot_turnaround_min', 'label' => 'Depot / Gate Turnaround (Menit)'],
                    ['key' => 'ocr_pending_approval', 'label' => 'OCR Menunggu Approval'],
                    ['key' => 'cost_per_km', 'label' => 'Cost per Kilometer (Rp/km)'],
                ],
                'is_active' => true,
            ],
            [
                'code' => 'APP_WAREHOUSE_DIST',
                'name' => 'Warehouse & Retail Distribution',
                'tagline' => 'Pergudangan FMCG, Pusat Distribusi/CFS, & Rekonsiliasi Stok 3-Event',
                'description' => 'Aplikasi pergudangan FMCG, pusat distribusi/CFS, dan distribusi ritel 24/7 dengan kontrol rekonsiliasi stok 3-event (Dispatched = Good + Damaged + Shortage), 32 KPI dasar + 6 KPI Gudang & Ritel.',
                'default_dashboard_component' => 'WarehouseDistDashboard',
                'uses_legacy_car_carrier_ui' => false,
                'uses_fleet_management' => true,
                'navigation_schema' => [
                    [
                        'key' => 'dashboard',
                        'label' => 'Warehouse Control Tower',
                        'items' => [
                            ['text' => 'Dashboard Distribusi & Stok', 'url' => '/admin/dashboard', 'icon' => 'VDashboard'],
                            ['text' => 'Control Tower & Selisih', 'url' => '/admin/movements/control-tower', 'icon' => 'VCrash'],
                        ],
                    ],
                    [
                        'key' => 'deliveries',
                        'label' => 'Operasional Mutasi & Toko',
                        'items' => [
                            ['text' => 'Daftar Mutasi & Pengiriman', 'url' => '/admin/movements', 'icon' => 'VDelivery'],
                            ['text' => 'Buat Mutasi / STO', 'url' => '/admin/movements/create', 'icon' => 'VApproval'],
                        ],
                    ],
                    [
                        'key' => 'fleet_hr',
                        'label' => 'Armada & Driver',
                        'items' => [
                            ['text' => 'Armada Wingbox / FTL', 'url' => '/admin/trailers/trailer', 'icon' => 'VTrailer'],
                            ['text' => 'Driver Distribusi', 'url' => '/admin/driver', 'icon' => 'VDriver'],
                        ],
                    ],
                    [
                        'key' => 'master_data',
                        'label' => 'Master Gudang & Klien',
                        'items' => [
                            ['text' => 'Gudang & Hub Pool', 'url' => '/admin/location-pool', 'icon' => 'VMapsPin'],
                            ['text' => 'Pelanggan & Toko', 'url' => '/admin/data/pelanggan', 'icon' => 'VEmployee'],
                        ],
                    ],
                    [
                        'key' => 'settings',
                        'label' => 'Tata Kelola Tenant',
                        'items' => [
                            ['text' => 'Perusahaan & Akses Tim', 'url' => '/admin/companies', 'icon' => 'VSetting'],
                            ['text' => 'Manajemen User', 'url' => '/admin/users', 'icon' => 'VProfile'],
                        ],
                    ],
                ],
                'domain_vocabulary' => [
                    'movement_label' => 'Mutasi & Distribusi Stok',
                    'movement_plural' => 'Daftar Mutasi Gudang & Toko',
                    'item_label' => 'SKU / Karton / Palet',
                    'handoff_label' => 'Rekonsiliasi & e-POD Gudang',
                    'origin_label' => 'Gudang / DC Asal',
                    'destination_label' => 'Gudang / Toko Tujuan',
                    'custodian_label' => 'PIC Gudang / Kurir',
                    'create_cta' => '+ Buat Mutasi Stok',
                ],
                'enabled_movement_profile_codes' => [
                    'INTER_WAREHOUSE_TRANSFER',
                    'INTERNAL_UNIT_TRANSFER',
                    'CROSS_DOCKING',
                    'WAREHOUSE_TO_STORE',
                    'RTI_PALLET_POOLING',
                    'REVERSE_RMA_RETURN',
                ],
                'kpi_widgets' => [
                    ['key' => 'perfect_order_rate', 'label' => 'Perfect Order Rate (%)'],
                    ['key' => 'picking_accuracy', 'label' => 'Order Picking Accuracy (%)'],
                    ['key' => 'dock_to_stock_hours', 'label' => 'Dock-to-Stock Time (Jam)'],
                    ['key' => 'order_fill_rate', 'label' => 'Order Fill Rate (%)'],
                    ['key' => 'reconciliation_discrepancy', 'label' => 'Selisih / Kerusakan Stok'],
                    ['key' => 'waiting_time_min', 'label' => 'Waiting Time Dock (Menit)'],
                ],
                'is_active' => true,
            ],
            [
                'code' => 'APP_COLD_CHAIN_FOOD',
                'name' => 'Cold Chain & Food Distribution',
                'tagline' => 'Cold Storage & Transportasi Berpendingin (HACCP / BPOM CDOB)',
                'description' => 'Aplikasi cold storage & transportasi berpendingin standar HACCP / BPOM CDOB dengan pemantauan suhu/kelembapan & pintu reefer kontinu, deteksi temperature excursion real-time, kepatuhan FEFO, serta 32 KPI dasar + 6 KPI Rantai Dingin.',
                'default_dashboard_component' => 'ColdChainDashboard',
                'uses_legacy_car_carrier_ui' => false,
                'uses_fleet_management' => true,
                'navigation_schema' => [
                    [
                        'key' => 'dashboard',
                        'label' => 'Cold Chain Control Tower',
                        'items' => [
                            ['text' => 'Dashboard Rantai Dingin', 'url' => '/admin/dashboard', 'icon' => 'VDashboard'],
                            ['text' => '24/7 Thermal Command Center', 'url' => '/admin/cold-chain/command-center', 'icon' => 'VMonitor'],
                            ['text' => 'Live Telemetry & Excursion', 'url' => '/admin/movements/control-tower', 'icon' => 'VCrash'],
                        ],
                    ],
                    [
                        'key' => 'cold_chain_ops',
                        'label' => 'Operasional Cold Chain (CDOB)',
                        'items' => [
                            ['text' => 'Cold Storage & Chambers', 'url' => '/admin/cold-chain/chambers', 'icon' => 'VMapsPin'],
                            ['text' => 'Stok Batch & FEFO Engine', 'url' => '/admin/cold-chain/inventory-fefo', 'icon' => 'VItem'],
                            ['text' => 'Reefer Multi-Zone & Kalibrasi Sensor', 'url' => '/admin/cold-chain/reefer-assets', 'icon' => 'VTrailer'],
                            ['text' => 'Traceability & Recall Radar', 'url' => '/admin/cold-chain/traceability', 'icon' => 'VCheckpoint'],
                        ],
                    ],
                    [
                        'key' => 'deliveries',
                        'label' => 'Distribusi & Batch Pangan',
                        'items' => [
                            ['text' => 'Transfer & Pengiriman Pangan', 'url' => '/admin/movements', 'icon' => 'VDelivery'],
                            ['text' => 'Buat Transfer Cold Chain', 'url' => '/admin/movements/create', 'icon' => 'VApproval'],
                        ],
                    ],
                    [
                        'key' => 'fleet_hr',
                        'label' => 'Armada Reefer & Driver',
                        'items' => [
                            ['text' => 'Armada Berpendingin', 'url' => '/admin/trailers/trailer', 'icon' => 'VTrailer'],
                            ['text' => 'Driver Cold Chain', 'url' => '/admin/driver', 'icon' => 'VDriver'],
                        ],
                    ],
                    [
                        'key' => 'master_data',
                        'label' => 'Master Hub & Gudang',
                        'items' => [
                            ['text' => 'Cold Storage & Hub', 'url' => '/admin/location-pool', 'icon' => 'VMapsPin'],
                            ['text' => 'Klien & Toko', 'url' => '/admin/data/pelanggan', 'icon' => 'VEmployee'],
                        ],
                    ],
                    [
                        'key' => 'settings',
                        'label' => 'Tata Kelola Tenant',
                        'items' => [
                            ['text' => 'Perusahaan & Akses Tim', 'url' => '/admin/companies', 'icon' => 'VSetting'],
                            ['text' => 'Manajemen User', 'url' => '/admin/users', 'icon' => 'VProfile'],
                        ],
                    ],
                ],
                'domain_vocabulary' => [
                    'movement_label' => 'Transfer Cold Chain',
                    'movement_plural' => 'Distribusi Pangan & Batch',
                    'item_label' => 'Batch / Lot Pangan (FEFO)',
                    'handoff_label' => 'Serah Terima & e-POD Suhu',
                    'origin_label' => 'Cold Storage Asal',
                    'destination_label' => 'Hub / Toko Tujuan',
                    'custodian_label' => 'Penanggung Jawab Rantai Dingin',
                    'create_cta' => '+ Buat Transfer Pangan',
                ],
                'enabled_movement_profile_codes' => [
                    'COLD_CHAIN_FOOD_TRANSFER',
                    'DSD_CONSIGNMENT_VMI',
                    'PRODUCT_RECALL_DISPOSAL',
                ],
                'kpi_widgets' => [
                    ['key' => 'temp_compliance_pct', 'label' => 'Temperature Compliance (%)'],
                    ['key' => 'record_coverage_pct', 'label' => 'Telemetry Record Coverage (%)'],
                    ['key' => 'excursion_response_min', 'label' => 'Excursion Response Time (Menit)'],
                    ['key' => 'fefo_compliance_pct', 'label' => 'FEFO Compliance Rate (%)'],
                    ['key' => 'spoilage_loss_pct', 'label' => 'Cold Spoilage / Product Loss (%)'],
                    ['key' => 'expiring_batches', 'label' => 'Batch Mendekati Kadaluarsa (FEFO)'],
                ],
                'is_active' => true,
            ],
            [
                'code' => 'APP_CORPORATE_ASSET',
                'name' => 'Dedicated Fleet & Corporate Logistics',
                'tagline' => 'Dedicated B2B Fleet, Green EV Logistics & BAST 2-Pihak Control Tower',
                'description' => 'Aplikasi logistik armada dedicated B2B (benchmark IDX: LAJU) dengan kontrol BAST 2-pihak, rasio armada EV/listrik, efisiensi empty miles & cost per KM, serta penyelesaian insiden SLA.',
                'default_dashboard_component' => 'CorporateAssetDashboard',
                'uses_legacy_car_carrier_ui' => false,
                'uses_fleet_management' => true,
                'navigation_schema' => [
                    [
                        'key' => 'dashboard',
                        'label' => 'Dedicated Control Tower',
                        'items' => [
                            ['text' => 'Dashboard Dedicated & SLA', 'url' => '/admin/dashboard', 'icon' => 'VDashboard'],
                            ['text' => 'Control Tower Dedicated', 'url' => '/admin/movements/control-tower', 'icon' => 'VCrash'],
                        ],
                    ],
                    [
                        'key' => 'deliveries',
                        'label' => 'Operasional Dedicated & BAST',
                        'items' => [
                            ['text' => 'Daftar Order Dedicated', 'url' => '/admin/movements', 'icon' => 'VDelivery'],
                            ['text' => 'Buat Order Dedicated / BAST', 'url' => '/admin/movements/create', 'icon' => 'VApproval'],
                        ],
                    ],
                    [
                        'key' => 'fleet_hr',
                        'label' => 'Armada Dedicated & EV Fleet',
                        'items' => [
                            ['text' => 'Armada & EV Truck', 'url' => '/admin/trailers/trailer', 'icon' => 'VTrailer'],
                            ['text' => 'Driver Dedicated', 'url' => '/admin/driver', 'icon' => 'VDriver'],
                        ],
                    ],
                    [
                        'key' => 'master_data',
                        'label' => 'Master Hub & Klien B2B',
                        'items' => [
                            ['text' => 'Hub & Lokasi Dedicated', 'url' => '/admin/location-pool', 'icon' => 'VMapsPin'],
                            ['text' => 'Klien & Toko B2B', 'url' => '/admin/data/pelanggan', 'icon' => 'VEmployee'],
                        ],
                    ],
                    [
                        'key' => 'settings',
                        'label' => 'Tata Kelola Tenant',
                        'items' => [
                            ['text' => 'Perusahaan & Akses Tim', 'url' => '/admin/companies', 'icon' => 'VSetting'],
                            ['text' => 'Manajemen User', 'url' => '/admin/users', 'icon' => 'VProfile'],
                        ],
                    ],
                ],
                'domain_vocabulary' => [
                    'movement_label' => 'Order Dedicated / BAST',
                    'movement_plural' => 'Pengiriman Dedicated & Transfer Aset',
                    'item_label' => 'Aset / Koli / Palet B2B',
                    'handoff_label' => 'BAST 2-Pihak & e-POD',
                    'origin_label' => 'Hub / DC Asal',
                    'destination_label' => 'DC / Toko B2B Tujuan',
                    'custodian_label' => 'PIC Dedicated / Driver',
                    'create_cta' => '+ Buat Order Dedicated / BAST',
                ],
                'enabled_movement_profile_codes' => [
                    'COMPANY_ASSET_TRANSFER',
                    'INTER_WAREHOUSE_TRANSFER',
                    'WAREHOUSE_TO_STORE',
                    'CUSTOMER_LAST_MILE',
                    'PROJECT_CARGO_TRANSFER',
                    'RTI_PALLET_POOLING',
                    'REVERSE_RMA_RETURN',
                ],
                'kpi_widgets' => [
                    ['key' => 'dedicated_sla_otif_pct', 'label' => 'Dedicated SLA / OTIF Rate (%)'],
                    ['key' => 'fleet_utilization_pct', 'label' => 'Fleet & Asset Utilization (%)'],
                    ['key' => 'bast_compliance_pct', 'label' => 'BAST 2-Pihak & e-POD Compliance (%)'],
                    ['key' => 'cost_per_km_idr', 'label' => 'Operational Cost per KM (Rp)'],
                    ['key' => 'green_fleet_pct', 'label' => 'Green / EV Fleet Ratio (%)'],
                    ['key' => 'incident_resolution_sla_pct', 'label' => 'Incident Resolution SLA (%)'],
                ],
                'is_active' => true,
            ],
        ];

        foreach ($blueprints as $bp) {
            CompanyAppBlueprint::updateOrCreate(['code' => $bp['code']], $bp);
        }

        $allowedCodes = ['APP_3PL_UNIVERSAL', 'APP_WAREHOUSE_DIST', 'APP_COLD_CHAIN_FOOD', 'APP_CORPORATE_ASSET'];
        Company::whereNotIn('app_blueprint_code', $allowedCodes)
            ->orWhereNull('app_blueprint_code')
            ->update(['app_blueprint_code' => 'APP_3PL_UNIVERSAL']);
        CompanyAppBlueprint::whereNotIn('code', $allowedCodes)->delete();
    }
}
