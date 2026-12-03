<?php

namespace App\Jobs;

use App\Models\ExceptionLog;
use App\Models\RequestLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use OwenIt\Auditing\Events\AuditCustom;

class DeleteLoggingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        // $exceptionLog = new ExceptionLog();
        // $requestLog = new RequestLog();

        // hapus ada exception log dan request log yang lebih dari 30 hari dari 30 hari yang lalu
        $days = 365;
        try {
            ExceptionLog::where('created_at', '<', now()->subDays($days))->delete();
            // Log::info('Exception Log delete success');
        } catch (\Exception $e) {
            Log::error('Exception Log delete failed: ' . $e->getMessage());
        }

        try {
            RequestLog::where('created_at', '<', now()->subDays($days))->delete();
            // Log::info('Request Log delete success');
        } catch (\Exception $e) {
            Log::error('Request Log delete failed: ' . $e->getMessage());
        }
    }
}
