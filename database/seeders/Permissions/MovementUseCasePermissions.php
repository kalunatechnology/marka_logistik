<?php

namespace Database\Seeders\Permissions;

class MovementUseCasePermissions
{
    public const DATA = [
        'group' => 'movement_use_cases',
        'sub_group' => [
            [
                'name' => 'cold_chain',
                'permission' => [
                    [
                        'name' => 'manage_cold_chambers',
                        'label' => 'Kelola Cold Storage & Chambers',
                    ],
                    [
                        'name' => 'manage_fefo_stock',
                        'label' => 'Kelola Stok Batch & FEFO Engine',
                    ],
                    [
                        'name' => 'approve_capa_disposition',
                        'label' => 'Setujui Disposisi CAPA & QC Batch',
                    ],
                    [
                        'name' => 'initiate_product_recall',
                        'label' => 'Inisiasi Kampanye Product Recall',
                    ],
                    [
                        'name' => 'publish_cold_audit',
                        'label' => 'Terbitkan Portal Audit Publik Cold Chain',
                    ],
                    [
                        'name' => 'monitor_thermal_command_center',
                        'label' => 'Pantau 24/7 Thermal Command Center & Intervensi',
                    ],
                ],
            ],
            [
                'name' => 'corporate_asset',
                'permission' => [
                    [
                        'name' => 'manage_dedicated_dispatch',
                        'label' => 'Kelola Order Dedicated & Dispatch Armada',
                    ],
                    [
                        'name' => 'manage_ev_fleet',
                        'label' => 'Kelola Armada EV & Wingbox Dedicated',
                    ],
                    [
                        'name' => 'verify_bast_custody',
                        'label' => 'Verifikasi BAST 2-Pihak & Rekonsiliasi',
                    ],
                    [
                        'name' => 'verify_ocr_cashier',
                        'label' => 'Verifikasi Kasir OCR Settlement',
                    ],
                    [
                        'name' => 'approve_ocr_ar',
                        'label' => 'Approval AR & Penerbitan Invoice OCR',
                    ],
                ],
            ],
        ],
    ];
}
