<?php

namespace App\Infrastructure\Providers;

use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Members\Contracts\MemberRepository;
use App\Domain\Policies\Contracts\PolicyRepository;
use App\Domain\Providers\Contracts\HealthcareProviderRepository;
use App\Infrastructure\Repositories\EloquentClaimRepository;
use App\Infrastructure\Repositories\EloquentHealthcareProviderRepository;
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
        ClaimRepository::class => EloquentClaimRepository::class,
        HealthcareProviderRepository::class => EloquentHealthcareProviderRepository::class,
        MemberRepository::class => EloquentMemberRepository::class,
        PolicyRepository::class => EloquentPolicyRepository::class,
    ];
}
