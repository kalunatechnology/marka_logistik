<?php

namespace Database\Seeders;

use App\Models\LocationPool;
use App\Models\RouteTemplate;
use App\Models\RouteTemplateStop;
use App\Models\Trailer;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class RouteTemplateSeeder extends Seeder
{
    public function run()
    {
        // 1. Seed Vehicle Types
        $vehicleTypes = [
            [
                'code' => 'CAR_CARRIER_6',
                'name' => 'Car Carrier 6-Slot (Semi-Trailer)',
                'cargo_mode' => 'vehicle_unit',
                'max_unit_capacity' => 6,
                'max_weight_kg' => 18000,
                'max_volume_cbm' => 45,
                'requires_assistant' => true,
            ],
            [
                'code' => 'SINGLE_CARRIER',
                'name' => 'Single Carrier',
                'cargo_mode' => 'vehicle_unit',
                'max_unit_capacity' => 2,
                'max_weight_kg' => 8000,
                'max_volume_cbm' => 20,
                'requires_assistant' => false,
            ],
            [
                'code' => 'WINGBOX_40',
                'name' => 'Wingbox 40 Feet (General Cargo)',
                'cargo_mode' => 'general_cargo',
                'max_unit_capacity' => 30,
                'max_weight_kg' => 24000,
                'max_volume_cbm' => 65,
                'requires_assistant' => true,
            ],
            [
                'code' => 'CDD_BOX',
                'name' => 'Colt Diesel Double (CDD) Box',
                'cargo_mode' => 'general_cargo',
                'max_unit_capacity' => 20,
                'max_weight_kg' => 6000,
                'max_volume_cbm' => 18,
                'requires_assistant' => false,
            ],
        ];

        foreach ($vehicleTypes as $vt) {
            VehicleType::updateOrCreate(['code' => $vt['code']], $vt);
        }

        $defaultCarCarrier = VehicleType::where('code', 'CAR_CARRIER_6')->first();
        if ($defaultCarCarrier) {
            Trailer::whereNull('vehicle_type_id')->update(['vehicle_type_id' => $defaultCarCarrier->id]);
        }

        // 2. Seed Route Templates from TemplateRouteDelivery
        $poolExists = fn ($id) => $id && LocationPool::where('id', $id)->exists();
        $rpsPool = LocationPool::where('name', 'like', '%RPS%')->orWhere('id', 11)->first();
        $ngoroPool = LocationPool::where('name', 'like', '%Ngoro%')->orWhere('id', 12)->first();
        $originPool = LocationPool::where('pool_type', 'keberangkatan')->first() ?? LocationPool::find(1);

        $templates = [
            [
                'code' => 'template1',
                'name' => 'Rute Reguler via Relay Point Semarang (RPS)',
                'origin_pool_id' => $originPool?->id,
                'destination_pool_id' => $rpsPool?->id,
                'total_distance_km' => 450,
                'estimated_duration_minutes' => 540,
                'stops' => [
                    ['location_pool_id' => 1, 'pool_type' => 'keberangkatan', 'sequence_order' => 1, 'eta_offset_minutes' => 0, 'requires_wac' => false],
                    ['location_pool_id' => 3, 'pool_type' => 'pool', 'sequence_order' => 2, 'eta_offset_minutes' => 90, 'requires_wac' => true],
                    ['location_pool_id' => 4, 'pool_type' => 'pool', 'sequence_order' => 3, 'eta_offset_minutes' => 180, 'requires_wac' => true],
                    ['location_pool_id' => null, 'pool_type' => 'loading', 'sequence_order' => 4, 'eta_offset_minutes' => 240, 'requires_wac' => true],
                    ['location_pool_id' => 8, 'pool_type' => 'pool_after_loading', 'sequence_order' => 5, 'eta_offset_minutes' => 330, 'requires_wac' => true],
                    ['location_pool_id' => 9, 'pool_type' => 'pool_after_loading', 'sequence_order' => 6, 'eta_offset_minutes' => 420, 'requires_wac' => true],
                    ['location_pool_id' => $rpsPool?->id ?? 11, 'pool_type' => 'unloading', 'sequence_order' => 7, 'eta_offset_minutes' => 480, 'requires_wac' => false],
                    ['location_pool_id' => 2, 'pool_type' => 'pulang', 'sequence_order' => 8, 'eta_offset_minutes' => 540, 'requires_wac' => false],
                ],
            ],
            [
                'code' => 'template2',
                'name' => 'Rute Reguler via NVDC Ngoro Mojokerto',
                'origin_pool_id' => $originPool?->id,
                'destination_pool_id' => $ngoroPool?->id,
                'total_distance_km' => 780,
                'estimated_duration_minutes' => 840,
                'stops' => [
                    ['location_pool_id' => 1, 'pool_type' => 'keberangkatan', 'sequence_order' => 1, 'eta_offset_minutes' => 0, 'requires_wac' => false],
                    ['location_pool_id' => 3, 'pool_type' => 'pool', 'sequence_order' => 2, 'eta_offset_minutes' => 90, 'requires_wac' => true],
                    ['location_pool_id' => 4, 'pool_type' => 'pool', 'sequence_order' => 3, 'eta_offset_minutes' => 180, 'requires_wac' => true],
                    ['location_pool_id' => null, 'pool_type' => 'loading', 'sequence_order' => 4, 'eta_offset_minutes' => 240, 'requires_wac' => true],
                    ['location_pool_id' => 8, 'pool_type' => 'pool_after_loading', 'sequence_order' => 5, 'eta_offset_minutes' => 360, 'requires_wac' => true],
                    ['location_pool_id' => 9, 'pool_type' => 'pool_after_loading', 'sequence_order' => 6, 'eta_offset_minutes' => 480, 'requires_wac' => true],
                    ['location_pool_id' => 10, 'pool_type' => 'pool_after_loading', 'sequence_order' => 7, 'eta_offset_minutes' => 600, 'requires_wac' => true],
                    ['location_pool_id' => $ngoroPool?->id ?? 12, 'pool_type' => 'unloading', 'sequence_order' => 8, 'eta_offset_minutes' => 720, 'requires_wac' => false],
                    ['location_pool_id' => 2, 'pool_type' => 'pulang', 'sequence_order' => 9, 'eta_offset_minutes' => 840, 'requires_wac' => false],
                ],
            ],
        ];

        foreach ($templates as $tpl) {
            $stops = $tpl['stops'];
            unset($tpl['stops']);
            $template = RouteTemplate::updateOrCreate(['code' => $tpl['code']], $tpl);

            if ($template->stops()->count() === 0) {
                foreach ($stops as $stop) {
                    $locId = $stop['location_pool_id'];
                    if ($locId !== null && !$poolExists($locId)) {
                        continue;
                    }
                    RouteTemplateStop::create([
                        'route_template_id' => $template->id,
                        'location_pool_id' => $locId,
                        'pool_type' => $stop['pool_type'],
                        'sequence_order' => $stop['sequence_order'],
                        'eta_offset_minutes' => $stop['eta_offset_minutes'],
                        'requires_wac' => $stop['requires_wac'],
                        'is_default' => true,
                    ]);
                }
            }
        }
    }
}

