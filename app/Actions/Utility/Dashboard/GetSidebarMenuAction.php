<?php

namespace App\Actions\Utility\Dashboard;

use App\Actions\Utility\Deliveries\GetDeliveryDetailMenuAction;
use App\Actions\Utility\Setting\GetSystemSettingMenuAction;

class GetSidebarMenuAction
{
    public function handle()
    {
        $getSystemSettingMenu = new GetSystemSettingMenuAction();
        $getDeliveryMenu = new GetDeliveryDetailMenuAction();

        return [
            [
                'text' => 'Dashboard',
                'url'  => route('dashboard.index'),
                'icon' => 'VDashboard',
                'can'  => 'view_general_dashboard'
            ],
            [
                'text' => 'Audit Trails',
                'icon' => 'VEmployee',
                'group' => true,
                'can'  => ['view_admin_logs'],
                'submenu' => [
                    [
                        'text' => 'Admin Logs',
                        'url'  => route('audits.admin-logs.index'),
                        'can'  => 'view_admin_logs',
                    ],
                    [
                        'text' => 'Api Logs',
                        'url'  => route('audits.api-logs.index'),
                        'can'  => 'view_admin_logs',
                    ]
                ],
            ],
            [
                'text' => 'Armada',
                'icon' => 'VTrailer',
                'group' => true,
                'can' => ['view_trailer', 'view_trailer_checks'],
                'submenu' => [
                    [
                        'text' => 'Data Armada',
                        'url'  => route('trailers.trailer.index'),
                        'can'  => ['view_trailer']
                    ],
                    [
                        'text' => 'Cek Armada (SMG)',
                        'url'  => route('trailers.check.index'),
                        'can'  => ['view_trailer_checks']
                    ]
                ],
            ],
            [
                'text' => 'Mobil',
                'icon' => 'VTrailer',
                'group' => true,
                'can' => ['view_car', 'view_car_type', 'view_car_color'],
                'submenu' => [
                    [
                        'text' => 'Data Mobil',
                        'url'  => route('cars.index'),
                        'can'  => ['view_car']
                    ],
                    [
                        'text' => 'Data Tipe Mobil',
                        'url'  => route('cars-type.index'),
                        'can'  => ['view_car_type']
                    ],
                    [
                        'text' => 'Data Warna Mobil',
                        'url'  => route('cars-color.index'),
                        'can'  => ['view_car_color']
                    ],

                ],
            ],
            [
                'text' => 'Data',
                'icon' => 'VUserCheck',
                'group' => true,
                'can' => ['view_data_apd_health'],
                'submenu' => [
                    [
                        'text' => 'Data APD & Kesehatan',
                        'url'  => route('delivery-driver-check.index'),
                        'can'  => ['view_data_apd_health']
                    ],
                    [
                        'text' => 'Data WAC',
                        'url'  => route('wac-trailer-check.index'),
                        'can'  => ['view_data_wac_trailer']
                    ],
                    [
                        'text' => 'Data WAC Gagal',
                        'url'  => route('failed-wac-trailer-check.index'),
                        'can'  => ['view_data_failed_wac']
                    ],
                    [
                        'text' => 'Data SOP',
                        'url'  => route('sop-check.index'),
                        'can'  => ['view_data_sop_trailer']
                    ],
                ],
            ],
            [
                'text' => 'Driver',
                'url'  => route('drivers.index'),
                'icon' => 'VDriver',
                'can'  => 'view_driver_management'
            ],

            [
                'text' => 'Pengiriman',
                'icon' => 'VDelivery',
                'group' => true,
                'can' => ['view_delivery_assigned', 'view_delivery_on_the_way', 'view_delivery_completed', 'view_delivery_sjkb_loading'],
                'submenu' => [
                    [
                        'text' => 'Penugasan',
                        'url'  => route('deliveries.assigned.index'),
                        'can'  => ['view_delivery_assigned']
                    ],
                    // [
                    //     'text' => 'Cek Driver & Asisten',
                    //     'url'  => route('deliveries.checked.index'),
                    //     'can'  => ['view_delivery_driver_check']
                    // ],
                    [
                        'text' => 'Dalam Perjalanan',
                        'url'  => route('deliveries.actived.index'),
                        'can'  => ['view_delivery_on_the_way']
                    ],
                    [
                        'text' => 'Selesai',
                        'url'  => route('deliveries.completed.index'),
                        'can'  => ['view_delivery_completed']
                    ],
                    [
                        'text' => 'SJKB & Loading',
                        'url'  => route('deliveries.sjkb-loading.index'),
                        'can'  => ['view_delivery_sjkb_loading']
                    ],
                ],
            ],
            [
                'text' => 'Informasi Abnormal Perjalanan',
                'url'  => route('incidents.index'),
                'icon' => 'VCrash',
                'can'  => 'view_incident_report_management'
            ],
            [
                'text' => 'Readiness',
                'icon' => 'VDelivery',
                'group' => true,
                'can' => ['view_daily_mp_readiness', 'view_daily_cc_readiness'],
                'submenu' => [
                    [
                        'text' => 'CC Readiness',
                        'url'  => route('readiness.cc-readiness.index'),
                        'can'  => ['view_daily_cc_readiness']
                    ],
                    [
                        'text' => 'MP Readiness',
                        'url'  => route('readiness.mp-readiness.index'),
                        'can'  => ['view_daily_mp_readiness']
                    ],
                ],
            ],
            [
                'text' => 'Data Lokasi Pool',
                'url'  => route('location-pool.index'),
                'icon' => 'VMapsPin',
                'can'  => 'view_location_pool_management'
            ],
            [
                'text' => 'Data Lokasi Check Point',
                'url'  => route('onroads.index'),
                'icon' => 'VMapsPin',
                'can'  => 'view_onroad_calling_steps'
            ],
            // [
            //     'text' => 'User Managements',
            //     'icon' => 'VSetting',
            //     'group' => true,
            //     'can' => ['view_user_management_systems_admin', 'view_user_management_systems_coordinator'],
            //     'submenu' => [
            //         [
            //             'text' => 'Admin',
            //             'url'  => route('users.admin.index'),
            //             'can'  => ['view_user_management_systems_admin']
            //         ],
            //         [
            //             'text' => 'Coordinator',
            //             'url'  => route('users.coordinator.index'),
            //             'can'  => ['view_user_management_systems_coordinator']
            //         ],
            //     ],
            // ],
            [
                'text' => 'Pengguna & Akses',
                'icon' => 'VEmployee',
                'url'  => route('companies.index'),
                'can'  => 'view_general_dashboard'
            ],
            [
                'text' => 'User Managements',
                'icon' => 'VEmployee',
                'url'  => route('users.index'),
                'can'  => 'view_user_management_systems'
            ],
            [
                'text' => 'Settings',
                'icon' => 'VSetting',
                'group' => true,
                'can' => ['view_systems_role_management'],
                'submenu' => [
                    [
                        'text' => 'Systems',
                        'url'  => $getSystemSettingMenu->handle()[1]['url'] ?? route('settings.systems.role.index'),
                        'can'  => ['view_systems_role_management']
                    ]
                ],
            ],
            [
                'text' => 'Unit Car Equipment',
                'url'  => route('unitequipment.index'),
                'icon' => 'VSetting',
                'can' => ['view_car_unit_equipment'],
            ],
            [
                'text' => 'Trailer Question',
                'icon' => 'VSetting',
                'group' => true,
                'can' => ['view_trailer_question_title', 'view_trailer_question'],
                'submenu' => [
                    [
                        'text' => 'Title',
                        'url'  =>  route('questions.title.index'),
                        'can'  => ['view_trailer_question_title']
                    ],
                    [
                        'text' => 'Question',
                        'url'  =>  route('questions.question.index'),
                        'can'  => ['view_trailer_question']
                    ]
                ],
            ],
        ];
    }
}
