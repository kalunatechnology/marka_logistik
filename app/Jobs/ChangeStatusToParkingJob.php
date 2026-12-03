<?php

namespace App\Jobs;

use App\Models\Delivery;
use App\Models\Trailer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ChangeStatusToParkingJob implements ShouldQueue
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
        try {
            DB::beginTransaction();

            // Get cached data
            $cachedTrailerOnProcess = Cache::get('trailer_on_the_way_delivery_job', collect());

            // Get current data
            $getDeliveryOnProcess = Delivery::whereIn("status", ["assigned", 'on_the_way'])->get();
            $currentTrailerOnProcess = $getDeliveryOnProcess->map(function ($delivery) {
                return $delivery->trailer->plate_number;
            });


            // Compare serialized data
            if ($cachedTrailerOnProcess->toJson() !== $currentTrailerOnProcess->toJson()) {
                // Update cache
                Cache::put('trailer_on_the_way_delivery_job', $currentTrailerOnProcess, now()->addMinutes(10));

                // Update status is_working in trailers table to 0 without trailer on process
                if (!$currentTrailerOnProcess->isEmpty()) {
                    Trailer::whereNotIn('plate_number', $currentTrailerOnProcess)->update(['is_working' => 0]);
                }

                Log::channel('cron')->info('[SUCCESS] Update status trailer success');
                DB::commit();
                return true;
            }

            Log::channel('cron')->info('No need to update status trailer');
            DB::commit();
            return true;
        } catch (\Throwable $th) {
            Log::channel('cron')->error('Update status trailer failed', ['error' => $th->getMessage()]);
            DB::rollBack();

            return false;
        }
    }
}
