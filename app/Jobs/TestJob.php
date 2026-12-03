<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TestJob implements ShouldQueue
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
        // Retrieve the existing cached data or create an empty array if none exists
        $existingData = Cache::get('testjob', []); // default to an empty array if 'testjob' is not set

        // Add new data to the existing array
        $newData = [
            'message' => 'Test Job is working',
            'time' => now()->format('Y-m-d H:i:s'),
        ];

        // Push the new data to the array
        $existingData[] = $newData;

        // If the data is more than 20, remove the first one
        if (count($existingData) > 20) {
            array_shift($existingData);
        }

        // Store the updated array back into the cache with a 20-minute expiration
        Cache::put('testjob', $existingData, now()->addMinutes(20));

        // Log the message to the console
        Log::channel('cron')->info('Test Job is working');
    }
}
