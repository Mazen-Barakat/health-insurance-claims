<?php

namespace App\Infrastructure\Providers;

use App\Application\Contracts\BusinessCalendar;
use App\Application\Contracts\TransactionManager;
use App\Infrastructure\Persistence\DatabaseTransactionManager;
use App\Infrastructure\Time\SystemBusinessCalendar;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

/**
 * Binds application-level contracts to their infrastructure implementations
 * and applies framework-wide safety settings.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register container bindings.
     */
    public function register(): void
    {
        $this->app->singleton(
            TransactionManager::class,
            fn (Application $app): TransactionManager => new DatabaseTransactionManager($app['db']->connection()),
        );

        $this->app->singleton(
            BusinessCalendar::class,
            fn (Application $app): BusinessCalendar => new SystemBusinessCalendar($app['config']->get('claims.timezone')),
        );
    }

    /**
     * Bootstrap application services.
     */
    public function boot(): void
    {
        // Surface N+1 queries and mistyped attributes during development and
        // testing instead of letting them pass silently.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
    }
}
