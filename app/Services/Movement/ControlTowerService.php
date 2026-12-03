<?php

namespace App\Services\Movement;

use App\Models\Movement\MovementException;
use App\Models\Movement\MovementOrder;
use App\Services\Company\CompanyExperienceResolver;
use App\Support\AbnormalEventCatalog;
use Carbon\Carbon;

class ControlTowerService
{
    public function __construct(
        private ExceptionEscalationService $escalationService
    ) {}

    public function buildForActiveCompany(): array
    {
        $experience = CompanyExperienceResolver::resolveForCurrentContext();
        $blueprintCode = $experience['blueprint_code'] ?? 'APP_3PL_UNIVERSAL';

        $domainCategory = match ($blueprintCode) {
            'APP_COLD_CHAIN_FOOD' => 'COLD_CHAIN_FOOD',
            'APP_WAREHOUSE_DIST' => 'WAREHOUSE_DIST',
            'APP_CORPORATE_ASSET' => 'CORPORATE_ASSET',
            default => 'THREE_PL_UNIVERSAL',
        };

        // Orders aktif terisolasi sesuai tenant & domain category
        $orders = MovementOrder::with(['profile', 'items', 'coldChainShipment', 'telemetryLogs', 'exceptions' => function ($q) {
                $q->latest('id');
            }])
            ->where(function ($q) use ($domainCategory) {
                $q->where('domain_category', $domainCategory)
                    ->orWhereNull('domain_category');
            })
            ->whereNotIn('lifecycle_status', ['COMPLETED', 'CANCELLED'])
            ->latest('id')
            ->limit(100)
            ->get();

        $criticalTypes = [
            'TEMP_EXCURSION',
            'DOOR_OPEN_ALERT',
            'VEHICLE_BREAKDOWN',
            'ROUTE_DEVIATION',
            'LONG_STOP_IDLE',
            'CARGO_DAMAGE_LOSS',
        ];

        $monitoredOrders = [];
        $greenCount = 0;
        $yellowCount = 0;
        $redCount = 0;
        $slaBreachedCount = 0;

        foreach ($orders as $order) {
            $signal = 'GREEN';
            $reasons = [];
            $slaFlags = [];

            // Evaluasi exception aktif
            $activeExceptions = $order->exceptions->filter(function ($ex) {
                return in_array($ex->status, ['OPEN', 'ACKNOWLEDGED', 'IN_PROGRESS'], true);
            });

            foreach ($activeExceptions as $ex) {
                $sla = $this->escalationService->computeSlaStatus($ex);
                if ($sla['any_breached']) {
                    $slaBreachedCount++;
                    $slaFlags[] = [
                        'exception_id' => $ex->id,
                        'title' => $ex->title,
                        'ack_breached' => $sla['ack_breached'],
                        'intervention_breached' => $sla['intervention_breached'],
                    ];
                }

                if (in_array($ex->exception_type, $criticalTypes, true) || $ex->severity === 'CRITICAL') {
                    $signal = 'RED';
                    $reasons[] = "Insiden kritis aktif: {$ex->title}";
                }
            }

            // Aturan RED khusus 3PL: Free-time kontainer sudah terlewati (Demurrage)
            if ($blueprintCode === 'APP_3PL_UNIVERSAL' && $order->free_time_expires_at) {
                $freeTime = Carbon::parse($order->free_time_expires_at);
                if ($freeTime->isPast()) {
                    $signal = 'RED';
                    $reasons[] = "Batas Free-Time kontainer telah terlewati (Demurrage aktif)";
                }
            }

            // Jika belum RED, evaluasi kondisi YELLOW
            if ($signal !== 'RED') {
                // 1. Keterlambatan kedatangan (terlewat < 60 menit)
                if ($order->planned_arrival_at && Carbon::parse($order->planned_arrival_at)->isPast()) {
                    $diffMin = Carbon::parse($order->planned_arrival_at)->diffInMinutes(now());
                    if ($diffMin <= 60) {
                        $signal = 'YELLOW';
                        $reasons[] = "Kedatangan tertunda {$diffMin} menit dari rencana";
                    } else {
                        // Terlambat > 60 menit naik ke RED
                        $signal = 'RED';
                        $reasons[] = "Keterlambatan tiba melebihi 60 menit ({$diffMin}m)";
                    }
                }

                // 2. Waktu tunggu dock > 45 menit (Origin / Dest Gate-In tanpa mulai muat/bongkar)
                if ($order->origin_gate_in_at && !$order->loading_start_at) {
                    $originWait = Carbon::parse($order->origin_gate_in_at)->diffInMinutes(now());
                    if ($originWait > 45) {
                        $signal = ($signal === 'RED') ? 'RED' : 'YELLOW';
                        $reasons[] = "Antre dock asal > 45 menit ({$originWait}m)";
                    }
                }

                if ($order->dest_gate_in_at && !$order->unloading_start_at) {
                    $destWait = Carbon::parse($order->dest_gate_in_at)->diffInMinutes(now());
                    if ($destWait > 45) {
                        $signal = ($signal === 'RED') ? 'RED' : 'YELLOW';
                        $reasons[] = "Antre dock tujuan > 45 menit ({$destWait}m)";
                    }
                }

                // 3. Khusus 3PL: Free-time kontainer < 24 jam (Peringatan Demurrage)
                if ($blueprintCode === 'APP_3PL_UNIVERSAL' && $order->free_time_expires_at) {
                    $freeTime = Carbon::parse($order->free_time_expires_at);
                    if (!$freeTime->isPast() && $freeTime->diffInHours(now()) < 24) {
                        $signal = ($signal === 'RED') ? 'RED' : 'YELLOW';
                        $hoursLeft = round($freeTime->diffInHours(now()), 1);
                        $reasons[] = "Peringatan Demurrage: Free-time kontainer sisa {$hoursLeft} jam";
                    }
                }

                // 4. Khusus Cold Chain: Belum lolos Pre-Cooling saat status DRAFT/APPROVED
                if ($blueprintCode === 'APP_COLD_CHAIN_FOOD' && in_array($order->lifecycle_status, ['DRAFT', 'APPROVED'], true)) {
                    $shipment = $order->coldChainShipment;
                    if ($shipment && $shipment->pre_cooling_passed === false) {
                        $signal = ($signal === 'RED') ? 'RED' : 'YELLOW';
                        $reasons[] = "Pre-cooling reefer belum lolos verifikasi suhu";
                    }
                }

                // 5. Exception berstatus MEDIUM / HIGH non-kritis
                if ($signal !== 'YELLOW' && $activeExceptions->isNotEmpty()) {
                    $signal = 'YELLOW';
                    $reasons[] = "Terdapat " . $activeExceptions->count() . " anomali operasional terbuka";
                }
            }

            // Normal GREEN jika tidak ada isu
            if ($signal === 'GREEN') {
                $greenCount++;
                $reasons[] = "Beroperasi normal sesuai jadwal & koridor standar";
            } elseif ($signal === 'YELLOW') {
                $yellowCount++;
            } else {
                $redCount++;
            }

            $orderArray = $order->toArray();
            $orderArray['signal_color'] = $signal;
            $orderArray['signal_reasons'] = $reasons;
            $orderArray['sla_flags'] = $slaFlags;

            $monitoredOrders[] = $orderArray;
        }

        return [
            'summary' => [
                'green' => $greenCount,
                'yellow' => $yellowCount,
                'red' => $redCount,
                'total_monitored' => count($monitoredOrders),
                'sla_breached_exceptions' => $slaBreachedCount,
            ],
            'monitored_orders' => $monitoredOrders,
            'abnormal_catalog' => AbnormalEventCatalog::all(),
        ];
    }
}
