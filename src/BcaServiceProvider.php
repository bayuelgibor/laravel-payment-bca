<?php

namespace ESolution\BCAPayment;

use ESolution\BCAPayment\Services\BcaCallbackService;
use ESolution\BCAPayment\Services\VirtualAccountService;
use Illuminate\Support\ServiceProvider;

class BcaServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/bca.php', 'bca');

        // Register services as singletons for efficiency
        $this->app->singleton(VirtualAccountService::class, function ($app) {
            return new VirtualAccountService;
        });

        $this->app->singleton(BcaCallbackService::class, function ($app) {
            return new BcaCallbackService($app->make(VirtualAccountService::class));
        });

        // Add aliases
        $this->app->alias(VirtualAccountService::class, 'bca-va-service');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/bca.php' => config_path('bca.php'),
        ], 'bca-config');

        // Automatically load and publish migrations
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'bca-migrations');

        // Load internal routes for callbacks (as defined before)
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
    }
}
