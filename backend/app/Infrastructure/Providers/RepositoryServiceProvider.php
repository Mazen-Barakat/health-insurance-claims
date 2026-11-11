<?php

namespace App\Infrastructure\Providers;

use App\Domain\Members\Contracts\MemberRepository;
use App\Domain\Policies\Contracts\PolicyRepository;
use App\Infrastructure\Repositories\EloquentMemberRepository;
use App\Infrastructure\Repositories\EloquentPolicyRepository;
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
    public array $singletons = [
        MemberRepository::class => EloquentMemberRepository::class,
        PolicyRepository::class => EloquentPolicyRepository::class,
    ];
}
