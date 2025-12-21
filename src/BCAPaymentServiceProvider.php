<?php

namespace ESolution\BCAPayment;

use Illuminate\Support\ServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

class BCAPaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/bca.php', 'bca');
    }

    public function boot(): void
    {
        $this->publishes([__DIR__ . '/../config/bca.php' => config_path('bca.php')], 'bca-config');

        if (! class_exists('CreateBcaTables')) {
            $this->publishes([
                __DIR__ . '/../database/migrations/2025_11_02_000000_create_bca_tables.php' => database_path('migrations/2025_11_02_000000_create_bca_tables.php'),
                __DIR__ . '/../database/migrations/2025_11_02_000200_create_bca_billings_table.php' => database_path('migrations/2025_11_02_000200_create_bca_billings_table.php'),
            ], 'bca-migrations');
        }

        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');

        if ($this->app->runningInConsole()) {
            $this->commands([
                \ESolution\BCAPayment\Console\BcaReconcileCommand::class
            ]);
        }

        $this->app->afterResolving(Schedule::class, function (Schedule $schedule) {
            if (config('bca.schedule.enabled', true)) {
                $cron = config('bca.schedule.cron', '*/5 * * * *');
                $schedule->command('bca:reconcile')->cron($cron)->onOneServer();
            }
        });
    }
}
