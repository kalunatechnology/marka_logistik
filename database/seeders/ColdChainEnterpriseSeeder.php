<?php

namespace Database\Seeders;

use App\Models\ColdChain\ColdChamber;
use App\Models\ColdChain\ColdInventoryBatch;
use App\Models\ColdChain\ColdIoTSensor;
use App\Models\ColdChain\ReeferCompartment;
use App\Models\Company;
use App\Models\LocationPool;
use App\Models\Trailer;
use Illuminate\Database\Seeder;

class ColdChainEnterpriseSeeder extends Seeder
{
    public function run(): void
    {
        $foodCompany = Company::where('app_blueprint_code', 'APP_COLD_CHAIN_FOOD')->first();
        if (!$foodCompany) {
            return;
        }

        $companyId = $foodCompany->id;
        $pool = LocationPool::where('company_id', $companyId)->first() ?? LocationPool::first();

        // 1. Seed 4 Cold Chambers & Ante-Rooms
        $chambers = [
            [
                'code' => 'CHM-FRZ-01',
                'name' => 'Cold Storage Freezer 01',
                'temp_regime' => 'FROZEN',
                'target_min_c' => -22.0,
                'target_max_c' => -18.0,
                'capacity_pallets' => 200,
                'occupied_pallets' => 120,
                'current_temp_c' => -20.5,
                'current_humidity_pct' => 85.0,
                'status' => 'NORMAL',
            ],
            [
                'code' => 'CHM-CHL-01',
                'name' => 'Cold Storage Chiller 01',
                'temp_regime' => 'CHILLED',
                'target_min_c' => 2.0,
                'target_max_c' => 6.0,
                'capacity_pallets' => 150,
                'occupied_pallets' => 95,
                'current_temp_c' => 4.2,
                'current_humidity_pct' => 88.0,
                'status' => 'NORMAL',
            ],
            [
                'code' => 'CHM-BLF-01',
                'name' => 'Blast Freezer Fast 01',
                'temp_regime' => 'BLAST_FREEZER',
                'target_min_c' => -38.0,
                'target_max_c' => -30.0,
                'capacity_pallets' => 50,
                'occupied_pallets' => 15,
                'current_temp_c' => -34.8,
                'current_humidity_pct' => 70.0,
                'status' => 'NORMAL',
            ],
            [
                'code' => 'CHM-ANT-01',
                'name' => 'Ante-Room Staging Dock',
                'temp_regime' => 'ANTE_ROOM',
                'target_min_c' => 8.0,
                'target_max_c' => 12.0,
                'capacity_pallets' => 80,
                'occupied_pallets' => 30,
                'current_temp_c' => 10.1,
                'current_humidity_pct' => 75.0,
                'status' => 'NORMAL',
            ],
        ];

        $createdChambers = [];
        foreach ($chambers as $c) {
            $createdChambers[$c['code']] = ColdChamber::updateOrCreate(
                ['company_id' => $companyId, 'code' => $c['code']],
                array_merge($c, [
                    'location_pool_id' => $pool?->id,
                    'last_ping_at' => now(),
                ])
            );
        }

        // 2. Seed 5 Sensors (4 Valid, 1 Expired)
        $sensorsData = [
            [
                'sensor_code' => 'IOT-CHM-01',
                'device_type' => 'CHAMBER_PROBE',
                'calibration_cert_no' => 'CAL-2026-CHM01',
                'calibrated_at' => now()->subMonths(2),
                'calibration_due_at' => now()->addMonths(10),
                'battery_pct' => 98,
                'is_active' => true,
            ],
            [
                'sensor_code' => 'IOT-REEFER-F01',
                'device_type' => 'REEFER_LOGGER',
                'calibration_cert_no' => 'CAL-2026-RF01',
                'calibrated_at' => now()->subMonths(1),
                'calibration_due_at' => now()->addMonths(11),
                'battery_pct' => 95,
                'is_active' => true,
            ],
            [
                'sensor_code' => 'IOT-REEFER-R01',
                'device_type' => 'REEFER_LOGGER',
                'calibration_cert_no' => 'CAL-2026-RR01',
                'calibrated_at' => now()->subMonths(1),
                'calibration_due_at' => now()->addMonths(11),
                'battery_pct' => 92,
                'is_active' => true,
            ],
            [
                'sensor_code' => 'IOT-REEFER-F02',
                'device_type' => 'REEFER_LOGGER',
                'calibration_cert_no' => 'CAL-2026-RF02',
                'calibrated_at' => now()->subMonths(3),
                'calibration_due_at' => now()->addMonths(9),
                'battery_pct' => 88,
                'is_active' => true,
            ],
            [
                'sensor_code' => 'IOT-REEFER-EXPIRED',
                'device_type' => 'REEFER_LOGGER',
                'calibration_cert_no' => 'CAL-2025-OLD01',
                'calibrated_at' => now()->subMonths(14),
                'calibration_due_at' => now()->subMonths(2), // EXPIRED untuk uji blokir CDOB
                'battery_pct' => 45,
                'is_active' => true,
            ],
        ];

        $createdSensors = [];
        foreach ($sensorsData as $s) {
            $createdSensors[$s['sensor_code']] = ColdIoTSensor::updateOrCreate(
                ['company_id' => $companyId, 'sensor_code' => $s['sensor_code']],
                array_merge($s, ['last_seen_at' => now()])
            );
        }

        // 3. Seed 2 Trailers dengan Multi-Compartment
        $trailer1 = Trailer::updateOrCreate(
            ['plate_number' => 'B 9201 SPN'],
            [
                'company_id' => $companyId,
                'name' => 'Hino 500 Reefer Dual-Temp',
                'type' => 'semi-trailer',
                'brand' => 'Hino',
                'model' => 'FL 260 JW',
                'year' => '2023',
                'stnk_number' => 'STNK-SPN-01',
                'stnk_expired' => now()->addYear(),
                'kir_number' => 'KIR-SPN-01',
                'kir_expired' => now()->addMonths(6),
                'bpkb_number' => 'BPKB-SPN-01',
                'bpkb_expired' => now()->addYears(5),
                'cc_assurance_number' => 'ASSUR-SPN-01',
                'cc_assurance_expired' => now()->addYear()->format('Y-m-d'),
                'is_active' => true,
            ]
        );

        ReeferCompartment::updateOrCreate(
            ['trailer_id' => $trailer1->id, 'compartment_code' => 'COMP-FRONT'],
            [
                'company_id' => $companyId,
                'name' => 'Zona Depan (Frozen)',
                'temp_regime' => 'FROZEN',
                'min_temp_c' => -22.0,
                'max_temp_c' => -18.0,
                'max_weight_kg' => 6000.0,
                'max_pallets' => 6,
                'sensor_id' => $createdSensors['IOT-REEFER-F01']->id,
                'is_active' => true,
            ]
        );

        ReeferCompartment::updateOrCreate(
            ['trailer_id' => $trailer1->id, 'compartment_code' => 'COMP-REAR'],
            [
                'company_id' => $companyId,
                'name' => 'Zona Belakang (Chilled)',
                'temp_regime' => 'CHILLED',
                'min_temp_c' => 2.0,
                'max_temp_c' => 6.0,
                'max_weight_kg' => 6000.0,
                'max_pallets' => 6,
                'sensor_id' => $createdSensors['IOT-REEFER-R01']->id,
                'is_active' => true,
            ]
        );

        $trailer2 = Trailer::updateOrCreate(
            ['plate_number' => 'B 9202 SPN'],
            [
                'company_id' => $companyId,
                'name' => 'Isuzu Giga Reefer Single-Zone',
                'type' => 'semi-trailer',
                'brand' => 'Isuzu',
                'model' => 'FVM 240',
                'year' => '2022',
                'stnk_number' => 'STNK-SPN-02',
                'stnk_expired' => now()->addYear(),
                'kir_number' => 'KIR-SPN-02',
                'kir_expired' => now()->addMonths(6),
                'bpkb_number' => 'BPKB-SPN-02',
                'bpkb_expired' => now()->addYears(5),
                'cc_assurance_number' => 'ASSUR-SPN-02',
                'cc_assurance_expired' => now()->addYear()->format('Y-m-d'),
                'is_active' => true,
            ]
        );

        ReeferCompartment::updateOrCreate(
            ['trailer_id' => $trailer2->id, 'compartment_code' => 'COMP-EXP-TEST'],
            [
                'company_id' => $companyId,
                'name' => 'Zona Pengujian Sensor Kadaluarsa',
                'temp_regime' => 'FROZEN',
                'min_temp_c' => -20.0,
                'max_temp_c' => -15.0,
                'max_weight_kg' => 8000.0,
                'max_pallets' => 8,
                'sensor_id' => $createdSensors['IOT-REEFER-EXPIRED']->id,
                'is_active' => true,
            ]
        );

        // 4. Seed 6 Batch Stok Pangan dengan Expired At Berjenjang (FEFO Testing)
        $batches = [
            // SKU BEEF-WAGYU-A5 (Frozen) - 2 Batch
            [
                'cold_chamber_id' => $createdChambers['CHM-FRZ-01']->id,
                'sku_code' => 'BEEF-WAGYU-A5',
                'sku_name' => 'Wagyu Beef Ribeye A5 Cut',
                'batch_lot_number' => 'LOT-WGY-202611-01',
                'uom' => 'KG',
                'qty_on_hand' => 100.0,
                'qty_reserved' => 0.0,
                'temp_regime' => 'FROZEN',
                'manufactured_at' => now()->subMonths(3),
                'expired_at' => now()->addDays(20), // Expiry lebih dekat -> FEFO 1st
                'qc_status' => 'RELEASED',
                'coa_number' => 'COA-WGY-001',
            ],
            [
                'cold_chamber_id' => $createdChambers['CHM-FRZ-01']->id,
                'sku_code' => 'BEEF-WAGYU-A5',
                'sku_name' => 'Wagyu Beef Ribeye A5 Cut',
                'batch_lot_number' => 'LOT-WGY-202611-02',
                'uom' => 'KG',
                'qty_on_hand' => 150.0,
                'qty_reserved' => 0.0,
                'temp_regime' => 'FROZEN',
                'manufactured_at' => now()->subMonths(1),
                'expired_at' => now()->addDays(60), // Expiry lebih lama -> FEFO 2nd
                'qc_status' => 'RELEASED',
                'coa_number' => 'COA-WGY-002',
            ],
            // SKU SALMON-FILLET (Frozen)
            [
                'cold_chamber_id' => $createdChambers['CHM-FRZ-01']->id,
                'sku_code' => 'SALMON-FILLET',
                'sku_name' => 'Norwegian Salmon Sashimi Fillet',
                'batch_lot_number' => 'LOT-SLM-202611-01',
                'uom' => 'KG',
                'qty_on_hand' => 80.0,
                'qty_reserved' => 0.0,
                'temp_regime' => 'FROZEN',
                'manufactured_at' => now()->subMonths(2),
                'expired_at' => now()->addDays(10), // < 14 hari (Near Expiry)
                'qc_status' => 'RELEASED',
                'coa_number' => 'COA-SLM-001',
            ],
            // SKU MILK-FRESH-1L (Chilled) - 2 Batch
            [
                'cold_chamber_id' => $createdChambers['CHM-CHL-01']->id,
                'sku_code' => 'MILK-FRESH-1L',
                'sku_name' => 'Fresh Pasteurized Whole Milk 1L',
                'batch_lot_number' => 'LOT-MLK-202611-A',
                'uom' => 'BTL',
                'qty_on_hand' => 200.0,
                'qty_reserved' => 0.0,
                'temp_regime' => 'CHILLED',
                'manufactured_at' => now()->subDays(5),
                'expired_at' => now()->addDays(8), // FEFO 1st
                'qc_status' => 'RELEASED',
                'coa_number' => 'COA-MLK-01',
            ],
            [
                'cold_chamber_id' => $createdChambers['CHM-CHL-01']->id,
                'sku_code' => 'MILK-FRESH-1L',
                'sku_name' => 'Fresh Pasteurized Whole Milk 1L',
                'batch_lot_number' => 'LOT-MLK-202611-B',
                'uom' => 'BTL',
                'qty_on_hand' => 300.0,
                'qty_reserved' => 0.0,
                'temp_regime' => 'CHILLED',
                'manufactured_at' => now()->subDays(2),
                'expired_at' => now()->addDays(15), // FEFO 2nd
                'qc_status' => 'RELEASED',
                'coa_number' => 'COA-MLK-02',
            ],
            // SKU CHEESE-CHEDDAR (Chilled) - QC HOLD
            [
                'cold_chamber_id' => $createdChambers['CHM-CHL-01']->id,
                'sku_code' => 'CHEESE-CHEDDAR',
                'sku_name' => 'Imported Aged Cheddar Block',
                'batch_lot_number' => 'LOT-CHS-HOLD-01',
                'uom' => 'KG',
                'qty_on_hand' => 50.0,
                'qty_reserved' => 0.0,
                'temp_regime' => 'CHILLED',
                'manufactured_at' => now()->subMonths(1),
                'expired_at' => now()->addDays(90),
                'qc_status' => 'HOLD_QC', // Tidak boleh dipilih FEFO
                'coa_number' => 'COA-CHS-HOLD',
            ],
        ];

        foreach ($batches as $b) {
            ColdInventoryBatch::updateOrCreate(
                [
                    'company_id' => $companyId,
                    'batch_lot_number' => $b['batch_lot_number'],
                    'sku_code' => $b['sku_code'],
                ],
                $b
            );
        }
    }
}
