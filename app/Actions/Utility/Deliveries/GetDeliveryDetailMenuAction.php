<?php

namespace App\Actions\Utility\Deliveries;

use App\Helpers\Menu\Builder;
use App\Helpers\Menu\ModuleAccess;
use App\Models\Delivery;

class GetDeliveryDetailMenuAction
{
    public function handle($id)
    {
        $delivery = Delivery::with('operationProfile')->findOrFail($id);
        $status = $delivery->status;
        $profile = $delivery->operationProfile;

        $menu = [
            [
                'text' => 'Data Pengiriman',
                'header' => true
            ],
            [
                'text' => 'Informasi & Timeline',
                'url' => route('deliveries.detail.index', $id),
                'icon' => 'VList',
            ],
            [
                'text' => 'Rute & Checkpoint',
                'url' => route('deliveries.detail.pool.index', $id),
                'icon' => 'VRoute',
                'can' => 'view_pool'
            ],
        ];

        if ($status === 'assigned') {
            if (!$profile || $profile->requires_health_apd_check) {
                $menu[] = [
                    'text' => 'Cek Driver & Asisten',
                    'url' => route('deliveries.detail.check-driver-assistant', $id),
                    'icon' => 'VUserCheck',
                    'can' => 'view_driver_check_assigned'
                ];
            }
        } elseif (in_array($status, ['on_the_way', 'completed'])) {
            $cargoLabel = (!$profile || $profile->cargo_schema === 'VEHICLE_VIN') ? 'List Unit' : 'Daftar Muatan (Kargo)';
            $menu[] = [
                'text' => $cargoLabel,
                'url' => route('deliveries.detail.car-unit.index', $id),
                'icon' => 'VCarUnit',
                'can' => 'view_car_unit'
            ];

            if (!$profile || $profile->requires_pre_trip_wac || $profile->requires_rest_area_wac) {
                $menu[] = [
                    'text' => 'WAC Monitor',
                    'url' => route('deliveries.detail.wac-monitor.index', $id),
                    'icon' => 'VMonitor',
                    'can' => 'view_wac_monitor'
                ];
            }

            $menu[] = [
                'text' => 'OnRoad Monitoring',
                'url' => route('deliveries.detail.onroad-calling.index', $id),
                'icon' => 'VPhone',
                'can' => 'view_delivery_onroad_calling'
            ];

            if (!$profile || $profile->requires_pre_trip_wac) {
                $menu[] = [
                    'text' => 'Cek Armada (Load)',
                    'url' => route('deliveries.detail.trailer-check.loading', $id),
                    'icon' => 'VTruckCheck',
                    'can' => 'view_loading_trailer_check'
                ];
            }

            if (!$profile || $profile->requires_sop_behavior_check) {
                $menu[] = [
                    'text' => 'Cek SOP (Load)',
                    'url' => route('deliveries.detail.sop-check.loading', $id),
                    'icon' => 'VPersonCheck',
                    'can' => 'view_loading_sop_check'
                ];
            }

            $menu[] = [
                'text' => 'Loading & Surat Jalan',
                'url' => route('deliveries.detail.loading.index', $id),
                'icon' => 'VArrowUpBracket',
                'can' => 'view_loading'
            ];

            if (!$profile || $profile->requires_pre_trip_wac) {
                $menu[] = [
                    'text' => 'Cek Armada (Unload)',
                    'url' => route('deliveries.detail.trailer-check.index.unloading', $id),
                    'icon' => 'VTruckCheck',
                    'can' => 'view_unloading_trailer_check'
                ];
            }

            if (!$profile || $profile->requires_sop_behavior_check) {
                $menu[] = [
                    'text' => 'Cek SOP (Unload)',
                    'url' => route('deliveries.detail.sop-check-unloading.index', $id),
                    'icon' => 'VPersonCheck',
                    'can' => 'view_unloading_sop_check'
                ];
            }

            $menu[] = [
                'text' => 'Unloading & e-POD',
                'url' => route('deliveries.detail.unloading.index', $id),
                'icon' => 'VArrowDownBracket',
                'can' => 'view_unloading'
            ];

            if (!$profile || $profile->completion_trigger === 'ON_RETURN_TO_POOL') {
                $menu[] = [
                    'text' => 'Cek Armada (Return)',
                    'url' => route('deliveries.detail.trailer-check.return', $id),
                    'icon' => 'VTruckCheck',
                    'can' => 'view_kepulangan_trailer_check'
                ];
            }
        }

        $builder = new Builder([
            new ModuleAccess()
        ]);

        return array_values($builder->transformItems($menu));
    }
}
