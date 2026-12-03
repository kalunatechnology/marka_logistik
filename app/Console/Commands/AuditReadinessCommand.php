<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Movement\CompanyAppBlueprint;
use App\Models\Movement\MovementOutboxEvent;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditReadinessCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'marka:audit-readiness';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Audit kesiapan arsitektur 3 kategori logistik, isolasi tenant & integrasi sebelum Go-Live';

    public function handle(): int
    {
        $this->info("=== MARKA LOGISTIK PRODUCTION READINESS AUDIT ===");
        $this->info("Environment: " . app()->environment());
        $this->newLine();

        $rows = [];
        $hasFatalFailure = false;

        // 1. Tepat 4 Blueprint Aktif
        $validBlueprints = ['APP_3PL_UNIVERSAL', 'APP_WAREHOUSE_DIST', 'APP_COLD_CHAIN_FOOD', 'APP_CORPORATE_ASSET'];
        $activeBlueprints = CompanyAppBlueprint::where('is_active', true)->pluck('code')->toArray();
        sort($activeBlueprints);
        $expected = $validBlueprints;
        sort($expected);

        if ($activeBlueprints === $expected && count($activeBlueprints) === 4) {
            $rows[] = ['1. Blueprint Katalog', 'PASS', 'Tepat 4 kategori inti terdaftar (' . implode(', ', $activeBlueprints) . ')'];
        } else {
            $hasFatalFailure = true;
            $rows[] = ['1. Blueprint Katalog', 'FAIL', 'Ditemukan ' . count($activeBlueprints) . ' blueprint. Wajib tepat 4 kategori inti.'];
        }

        // 2. Tidak ada Company dengan app_blueprint_code kosong / di luar 3 kategori
        $invalidCompanies = Company::whereNull('app_blueprint_code')
            ->orWhereNotIn('app_blueprint_code', $validBlueprints)
            ->count();

        if ($invalidCompanies === 0) {
            $rows[] = ['2. Integritas Perusahaan', 'PASS', 'Seluruh perusahaan terpetakan ke salah satu dari 3 blueprint inti'];
        } else {
            $hasFatalFailure = true;
            $rows[] = ['2. Integritas Perusahaan', 'FAIL', "Ditemukan {$invalidCompanies} perusahaan dengan blueprint kosong/tidak valid"];
        }

        // 3. User Scope: Tidak ada user in_company tanpa company_id
        $orphanUsers = User::where('user_scope', 'in_company')
            ->whereNull('company_id')
            ->count();

        if ($orphanUsers === 0) {
            $rows[] = ['3. Isolasi User Scope', 'PASS', 'Seluruh user in_company terasosiasi dengan company_id yang sah'];
        } else {
            $hasFatalFailure = true;
            $rows[] = ['3. Isolasi User Scope', 'FAIL', "Ditemukan {$orphanUsers} user in_company tanpa company_id"];
        }

        // 4. Tabel Kritis Memiliki company_id & 0 NULL company_id
        $criticalTables = ['movement_orders', 'cold_chain_shipments', 'movement_ocr_settlements', 'tracking_events', 'sos'];
        $missingColumns = [];
        $nullCountTotal = 0;

        foreach ($criticalTables as $table) {
            if (!Schema::hasTable($table)) {
                $missingColumns[] = "Tabel {$table} tidak ditemukan";
                continue;
            }

            if (!Schema::hasColumn($table, 'company_id')) {
                $missingColumns[] = "{$table} missing company_id";
            } else {
                $nullCount = DB::table($table)->whereNull('company_id')->count();
                $nullCountTotal += $nullCount;
            }
        }

        if (empty($missingColumns) && $nullCountTotal === 0) {
            $rows[] = ['4. Isolasi Database (5 Tabel Kritis)', 'PASS', 'Semua tabel memiliki kolom company_id dengan 0 baris NULL'];
        } else {
            $hasFatalFailure = true;
            $detail = !empty($missingColumns) ? implode(', ', $missingColumns) : "Ditemukan {$nullCountTotal} baris dengan company_id NULL";
            $rows[] = ['4. Isolasi Database (5 Tabel Kritis)', 'FAIL', $detail];
        }

        // 5. Pemeriksaan Kesiapan Integrasi Env
        $isProduction = app()->environment('production');
        $tile38Secret = config('services.tile38.webhook_secret');
        $iotToken = config('services.iot.telemetry_token');
        $erpWebhookUrl = config('services.marka_erp.webhook_url');

        $missingEnvs = [];
        if (empty($tile38Secret)) $missingEnvs[] = 'TILE38_WEBHOOK_SECRET';
        if (empty($iotToken)) $missingEnvs[] = 'IOT_TELEMETRY_TOKEN';
        if (empty($erpWebhookUrl)) $missingEnvs[] = 'MARKA_ERP_WEBHOOK_URL';

        if (empty($missingEnvs)) {
            $rows[] = ['5. Kesiapan Konfigurasi Integrasi', 'PASS', 'Kunci rahasia Tile38, IoT Telemetry & Webhook ERP terkonfigurasi'];
        } elseif ($isProduction) {
            $hasFatalFailure = true;
            $rows[] = ['5. Kesiapan Konfigurasi Integrasi', 'FAIL', 'Env produksi wajib mengisi: ' . implode(', ', $missingEnvs)];
        } else {
            $rows[] = ['5. Kesiapan Konfigurasi Integrasi', 'WARN', 'Env lokal belum diset: ' . implode(', ', $missingEnvs) . ' (Diizinkan saat dev/testing)'];
        }

        // 6. Antrean Outbox Events PENDING / FAILED
        $pendingOutbox = MovementOutboxEvent::where('status', 'PENDING')->count();
        $failedOutbox = MovementOutboxEvent::where('status', 'FAILED')->count();

        if ($failedOutbox === 0) {
            $rows[] = ['6. Antrean ERP Outbox', 'PASS', "0 event FAILED. ({$pendingOutbox} antrean PENDING siap diproses)"];
        } else {
            $rows[] = ['6. Antrean ERP Outbox', 'WARN', "Ditemukan {$failedOutbox} event FAILED. Segera jalankan movements:dispatch-outbox"];
        }

        $this->table(['Komponen Audit', 'Status', 'Catatan Evaluasi'], $rows);

        if ($hasFatalFailure) {
            $this->error("\nAUDIT GAGAL: Ditemukan kriteria kritis yang belum memenuhi standar Go-Live.");
            return 1;
        }

        $this->info("\nAUDIT BERHASIL: Sistem siap untuk operasional Go-Live.");
        return 0;
    }
}
