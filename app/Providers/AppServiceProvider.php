<?php

namespace App\Providers;

use App\Log\CronLog;
use Carbon\Carbon;
use Illuminate\Support\ServiceProvider;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        config(['app.locale' => 'id']);
        Carbon::setLocale(config('app.locale'));

        if (!class_exists(\Maatwebsite\Excel\Facades\Excel::class) && file_exists(app_path('Support/ExcelShim.php'))) {
            require_once app_path('Support/ExcelShim.php');
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        config(['app.locale' => 'id']);
        Carbon::setLocale(config('app.locale'));

        // Load migrations from all nested subdirectories in database/migrations
        $migrationsPath = database_path('migrations');
        if (is_dir($migrationsPath)) {
            $directories = [$migrationsPath];
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($migrationsPath, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($iterator as $item) {
                if ($item->isDir()) {
                    $directories[] = $item->getPathname();
                }
            }
            $this->loadMigrationsFrom($directories);
        }

        if (class_exists(\Opcodes\LogViewer\Facades\LogViewer::class)) {
            \Opcodes\LogViewer\Facades\LogViewer::extend('cron', CronLog::class);
        }

        $env = config('app.env');
        if ($env === "production") {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
