<?php

namespace App\Actions\Utility\Dashboard;

use App\Helpers\Menu\Builder;
use App\Helpers\Menu\ModuleAccess;
use App\Models\Driver;
use App\Models\IncidentReport;
use App\Models\Trailer;
use Carbon\Carbon;

class GetNotificationMenuAction
{
    public function handle()
    {

        $oneMonthAfter = Carbon::now()->addMonth()->format('Y-m-d');
        $today = Carbon::now()->format('Y-m-d');
        // SIM
        // drivers license_expires
        $driverExpiredCount = Driver::where('license_expires', '<', $today)->count();
        $driverAlmostExpiredCount = Driver::whereBetween('license_expires', [$today, $oneMonthAfter])->count();
        $totalExpired = $driverExpiredCount + $driverAlmostExpiredCount;
        // STNK
        $stnkExpiredCount = Trailer::where('stnk_expired', '<', $today)->count();
        $stnkAlmostExpiredCount = Trailer::whereBetween('stnk_expired', [$today, $oneMonthAfter])->count();
        $totalStnk = $stnkExpiredCount + $stnkAlmostExpiredCount;
        // KIR
        $kirExpiredCount = Trailer::where('kir_expired', '<', $today)->count();
        $kirAlmostExpiredCount = Trailer::whereBetween('kir_expired', [$today, $oneMonthAfter])->count();
        $totalKir = $kirExpiredCount + $kirAlmostExpiredCount;
        // BPKB
        $bpkbExpiredCount = Trailer::where('bpkb_expired', '<', $today)->count();
        $bpkbAlmostExpiredCount = Trailer::whereBetween('bpkb_expired', [$today, $oneMonthAfter])->count();
        $totalBpkb = $bpkbExpiredCount + $bpkbAlmostExpiredCount;
        // CC Assurance
        $ccExpiredCount = Trailer::where('cc_assurance_expired', '<', $today)->count();
        $ccAlmostExpiredCount = Trailer::whereBetween('cc_assurance_expired', [$today, $oneMonthAfter])->count();
        $totalCc = $ccExpiredCount + $ccAlmostExpiredCount;


        $incident = IncidentReport::with(['trailer'])
            ->where('status', '!=', 'close')
            ->where('status', '!=', 'resolved')
            ->where('trailer_id', '!=', null)
            ->where('resolved_at', null);



        $menu = [
            [
                'text' => 'Pemberitahuan',
                'url' => route('notification.abnormal'),
                'header' => true
            ],
            [
                'text' => 'Informasi Abnormal ' . '(' . $incident->count() . ')',
                'url' => route('notification.abnormal'),
                'icon' =>  'VTruck',
                // 'can' => 'view_dashboard_notification'
            ],
            [
                'text' => 'STNK ' . '(' . $totalStnk . ')',
                'url' => route('notification.stnk'),
                'icon' =>  'VIdCard',
                // 'can' => 'view_dashboard_notification'
            ],
            [
                'text' => 'KIR ' . '(' . $totalKir . ')',
                'url' => route('notification.kir'),
                'icon' =>  'VTruck',
                // 'can' => 'view_dashboard_notification'
            ],
            [
                'text' => 'Plat Nomor ' . '(' . $totalBpkb . ')',
                'url' => route('notification.bpkb'),
                'icon' =>  'VTags',
                // 'can' => 'view_dashboard_notification'
            ],
            [
                'text' => 'SIM ' . '(' . $totalExpired . ')',
                'url' => route('notification.sim'),
                'icon' =>  'VIdCardAlt',
                // 'can' => 'view_dashboard_notification'
            ],
            [
                'text' => 'Asuransi CC ' . '(' . $totalCc . ')',
                'url' => route('notification.cc'),
                'icon' =>  'VHandHoldingUSD',
                // 'can' => 'view_dashboard_notification'
            ],
            [
                'text' => 'General Checkup ' . '(' . $this->countGeneralCheckup() . ')',
                'url' => route('notification.general-checkup'),
                'icon' =>  'VOilCan',
            ]
        ];

        $builderSidebar = new Builder([
            new ModuleAccess(),
        ]);

        return array_values($builderSidebar->transformItems($menu));
    }

    public function countGeneralCheckup()
    {
        // Ambil semua trailer yang memiliki general checkup tidak null
        $trailers = Trailer::whereNotNull('general_checkup')
            ->get()
            ->map(function ($trailer) {
                $trailer->after_2_month = date('Y-m-d', strtotime($trailer->general_checkup . ' +2 months'));
                $trailer->after_2_month_before_1_week = date('Y-m-d', strtotime($trailer->after_2_month . ' -1 week'));
                return $trailer;
            });

        // Filter trailer yang sesuai dengan kondisi
        $filteredTrailers = $trailers->filter(function ($trailer) {
            $oneWeekBefore = $trailer->after_2_month_before_1_week;
            $afterTwoMonths = $trailer->after_2_month;
            $today = date('Y-m-d');

            return ($today >= $oneWeekBefore && $today <= $afterTwoMonths) || ($today > $afterTwoMonths);
        });

        // Menghitung jumlah item yang sesuai dengan filter
        $totalItems = $filteredTrailers->count();

        return $totalItems;
    }
}
