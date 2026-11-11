<?php

namespace App\Infrastructure\Providers;

use App\Application\Contracts\BusinessCalendar;
use App\Application\Contracts\DecisionLog;
use App\Application\Contracts\TransactionManager;
use App\Infrastructure\Logging\ChannelDecisionLog;
use App\Infrastructure\Persistence\DatabaseTransactionManager;
use App\Infrastructure\Time\SystemBusinessCalendar;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Binds application-level contracts to their infrastructure implementations
 * and applies framework-wide safety settings and API rate limits.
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
            DecisionLog::class,
            fn (Application $app): DecisionLog => new ChannelDecisionLog(
                $app['log']->channel($app['config']->get('claims.decision_log_channel'))
            ),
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

        $this->configureRateLimits();
    }

    /**
     * Named limiters used by the API routes, counted per client IP address.
     */
    private function configureRateLimits(): void
    {
        RateLimiter::for('api-reads', fn (Request $request): Limit => Limit::perMinute(
            (int) config('claims.rate_limits.reads')
        )->by('reads|'.$request->ip()));

        RateLimiter::for('api-writes', fn (Request $request): Limit => Limit::perMinute(
            (int) config('claims.rate_limits.writes')
        )->by('writes|'.$request->ip()));
    }
}
