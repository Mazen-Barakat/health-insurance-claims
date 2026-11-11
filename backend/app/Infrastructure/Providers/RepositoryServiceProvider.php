<?php

namespace App\Infrastructure\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Binds repository contracts from the domain layer to their Eloquent
 * implementations, so use cases depend only on abstractions.
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Contract to implementation map, registered as singletons.
     *
     * @var array<class-string, class-string>
     */
    public array $singletons = [];
}
