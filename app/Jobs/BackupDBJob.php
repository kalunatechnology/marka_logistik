<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BackupDBJob implements ShouldQueue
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
            $filename = now()->toDateString() . '.sql';

            if (Storage::fileExists('db-backups/' . $filename)) {
                return true;
            }

            if (Storage::directoryMissing('db-backups')) {
                Storage::makeDirectory('db-backups');
            }

            $config = DB::getConfig();
            $credential = '--user=' . $config['username'] . ' --password=' . $config['password'] . ' --host=' . $config['host'];
            $path = storage_path('app/db-backups/' . $filename);

            exec('mysqldump ' . $credential . ' ' . $config['database'] . ' > ' . $path);

            Log::info('Database backup created successfully');
        } catch (\Exception $e) {
            Log::error('Database backup failed: ' . $e->getMessage());
        }
    }
}
