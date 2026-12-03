<?php

namespace App\Console\Commands;

use App\Models\Movement\MovementOutboxEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class DispatchMovementOutboxCommand extends Command
{
    protected $signature = 'movements:dispatch-outbox {--limit=50} {--dry-run}';

    protected $description = 'Dispatch PENDING/FAILED movement_outbox_events to Marka ERP webhook';

    public function handle(): int
    {
        $limit = (int) $this->option('limit');
        $dryRun = (bool) $this->option('dry-run');
        $webhookUrl = config('services.marka_erp.webhook_url');
        $apiKey = config('services.marka_erp.api_key');

        $events = MovementOutboxEvent::withoutGlobalScopes()
            ->where(function ($q) {
                $q->where('status', 'PENDING')
                    ->orWhere(function ($fq) {
                        $fq->where('status', 'FAILED')->where('attempts', '<', 5);
                    });
            })
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($events->isEmpty()) {
            $this->info('Tidak ada outbox event PENDING/FAILED untuk dikirim.');
            return self::SUCCESS;
        }

        if ($dryRun || empty($webhookUrl)) {
            $mode = $dryRun ? 'DRY-RUN' : 'NO_WEBHOOK_URL';
            $this->info("[{$mode}] Ditemukan {$events->count()} outbox event:");
            foreach ($events as $ev) {
                $this->line(" - #{$ev->id} [{$ev->event_type}] -> {$ev->target_erp_module} (idempotency: {$ev->idempotency_key})");
            }
            return self::SUCCESS;
        }

        $dispatched = 0;
        $failed = 0;

        foreach ($events as $event) {
            try {
                $response = Http::timeout(10)
                    ->withHeaders([
                        'X-API-Key' => (string) $apiKey,
                        'X-Idempotency-Key' => (string) $event->idempotency_key,
                    ])
                    ->post($webhookUrl, [
                        'event_id' => $event->id,
                        'company_id' => $event->company_id,
                        'movement_order_id' => $event->movement_order_id,
                        'event_type' => $event->event_type,
                        'target_erp_module' => $event->target_erp_module,
                        'payload' => $event->payload,
                    ]);

                if ($response->successful()) {
                    $event->update([
                        'status' => 'DISPATCHED',
                        'dispatched_at' => now(),
                        'last_error' => null,
                    ]);
                    $dispatched++;
                } else {
                    $event->update([
                        'status' => 'FAILED',
                        'attempts' => $event->attempts + 1,
                        'last_error' => 'HTTP ' . $response->status() . ': ' . substr($response->body(), 0, 500),
                    ]);
                    $failed++;
                }
            } catch (\Throwable $e) {
                $event->update([
                    'status' => 'FAILED',
                    'attempts' => $event->attempts + 1,
                    'last_error' => $e->getMessage(),
                ]);
                $failed++;
            }
        }

        $this->info("Outbox dispatch selesai: {$dispatched} DISPATCHED, {$failed} FAILED.");

        return self::SUCCESS;
    }
}
