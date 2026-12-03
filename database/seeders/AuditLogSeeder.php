<?php

namespace Database\Seeders;

use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AuditLogSeeder extends Seeder
{
    public function run()
    {
        $superAdmin = User::where('email', 'superadmin@boilerplate.com')->first();
        $opsManager = User::where('email', 'ops.manager@markalogistik.com')->first();
        $dispatcherJkt = User::where('email', 'dispatcher.jkt@markalogistik.com')->first();
        $driverBambang = User::where('email', 'driver.bambang@markalogistik.com')->first();
        $allUsers = User::all();

        $adminLogs = [];
        $apiLogs = [];

        // 1. Generate monthly historical admin audit logs across the past 12 months (Dec 2025 - Nov 2026)
        $startDate = Carbon::parse('2025-11-20');

        $adminActionTypes = [
            ['event' => 'created', 'url' => '/admin/data/manifest/create', 'code' => 201, 'type' => 'App\Models\Shipment'],
            ['event' => 'updated', 'url' => '/admin/data/manifest/status', 'code' => 200, 'type' => 'App\Models\Shipment'],
            ['event' => 'verified_pod', 'url' => '/admin/data/manifest/pod/verify', 'code' => 200, 'type' => 'App\Models\Shipment'],
            ['event' => 'assigned_fleet', 'url' => '/admin/data/fleet/assign', 'code' => 200, 'type' => 'App\Models\Shipment'],
            ['event' => 'exported_pdf', 'url' => '/admin/data/manifest/export-pdf', 'code' => 200, 'type' => 'App\Models\Shipment'],
            ['event' => 'created', 'url' => '/admin/settings/systems/user', 'code' => 201, 'type' => 'App\Models\User'],
            ['event' => 'updated', 'url' => '/admin/settings/systems/role/3', 'code' => 200, 'type' => 'App\Models\Role'],
            ['event' => 'login', 'url' => '/admin/login', 'code' => 200, 'type' => 'App\Models\User'],
        ];

        $apiActionTypes = [
            ['event' => 'login_driver', 'endpoint' => '/api/v1/authentication/login', 'code' => 200],
            ['event' => 'update_fcm_token', 'endpoint' => '/api/v1/authentication/fcm-token', 'code' => 200],
            ['event' => 'submit_checkpoint', 'endpoint' => '/api/v1/tracking/checkpoint', 'code' => 200],
            ['event' => 'scan_sorting_hub', 'endpoint' => '/api/v1/manifest/scan', 'code' => 200],
            ['event' => 'ping_gps_telemetry', 'endpoint' => '/api/v1/driver/gps', 'code' => 200],
            ['event' => 'upload_pod_signature', 'endpoint' => '/api/v1/manifest/pod/upload', 'code' => 200],
        ];

        // Seed 4-6 admin logs and 4-6 API logs per month across the 12 months
        for ($month = 0; $month <= 11; $month++) {
            $currentMonth = $startDate->copy()->addMonths($month);
            $yearStr = $currentMonth->format('Y');
            $monthNum = $currentMonth->format('m');

            // Admin logs for this month
            for ($j = 0; $j < 5; $j++) {
                $day = rand(2, 27);
                $logDate = Carbon::create($currentMonth->year, $currentMonth->month, $day, rand(8, 17), rand(5, 55));
                $act = $adminActionTypes[($month + $j) % count($adminActionTypes)];
                $user = $allUsers->random();

                $adminLogs[] = [
                    'user_type' => 'App\Models\User',
                    'user_id' => $user->id,
                    'event' => $act['event'],
                    'auditable_type' => $act['type'],
                    'auditable_id' => rand(1, 20),
                    'old_values' => json_encode(['status' => 'PENDING', 'period' => "$yearStr-$monthNum"]),
                    'new_values' => json_encode([
                        'status' => 'APPROVED',
                        'operator' => $user->name,
                        'audit_reference' => "AUD-$yearStr$monthNum-" . rand(100, 999)
                    ], JSON_PRETTY_PRINT),
                    'url' => 'http://127.0.0.1:8000' . $act['url'],
                    'ip_address' => '192.168.1.' . rand(100, 199),
                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36',
                    'platform' => 'admin_dashboard',
                    'status_code' => $act['code'],
                    'request' => json_encode(['action' => $act['event'], 'month' => "$yearStr-$monthNum"]),
                    'response' => json_encode(['success' => true, 'timestamp' => $logDate->timestamp]),
                    'created_at' => $logDate,
                    'updated_at' => $logDate,
                ];
            }

            // API logs for this month
            for ($k = 0; $k < 5; $k++) {
                $day = rand(2, 27);
                $logDate = Carbon::create($currentMonth->year, $currentMonth->month, $day, rand(6, 21), rand(5, 55));
                $apiAct = $apiActionTypes[($month + $k) % count($apiActionTypes)];
                $driverUser = $allUsers->where('name', '!=', 'Super Admin')->random();

                $apiLogs[] = [
                    'user_type' => 'App\Models\User',
                    'user_id' => $driverUser->id,
                    'event' => $apiAct['event'],
                    'auditable_type' => 'App\Models\Shipment',
                    'auditable_id' => rand(1, 20),
                    'old_values' => null,
                    'new_values' => json_encode([
                        'device' => 'Android Mobile Terminal',
                        'driver' => $driverUser->name,
                        'period' => "$yearStr-$monthNum"
                    ]),
                    'url' => 'http://127.0.0.1:8000' . $apiAct['endpoint'],
                    'ip_address' => '180.252.' . rand(100, 200) . '.' . rand(10, 240),
                    'user_agent' => 'MarkaBSP-DriverApp/2.4.1 (Linux; Android 14)',
                    'platform' => 'api',
                    'status_code' => $apiAct['code'],
                    'request' => json_encode([
                        'driver_email' => $driverUser->email,
                        'action' => $apiAct['event'],
                        'month' => "$yearStr-$monthNum"
                    ], JSON_PRETTY_PRINT),
                    'response' => json_encode([
                        'meta' => ['success' => true, 'message' => 'Processed successfully'],
                        'server_time' => $logDate->toDateTimeString()
                    ], JSON_PRETTY_PRINT),
                    'created_at' => $logDate,
                    'updated_at' => $logDate,
                ];
            }
        }

        // Insert in batches of 50 to avoid SQLite variable limit
        foreach (array_chunk($adminLogs, 30) as $chunk) {
            DB::table('audits')->insert($chunk);
        }

        foreach (array_chunk($apiLogs, 30) as $chunk) {
            DB::table('audits')->insert($chunk);
        }
    }
}
