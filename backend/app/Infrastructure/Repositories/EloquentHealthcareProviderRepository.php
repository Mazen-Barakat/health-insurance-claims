<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Providers\Contracts\HealthcareProviderRepository;
use App\Domain\Providers\Models\HealthcareProvider;
use Illuminate\Database\Eloquent\Collection;

/**
 * Eloquent implementation of the healthcare provider repository.
 */
final class EloquentHealthcareProviderRepository implements HealthcareProviderRepository
{
    /**
     * {@inheritDoc}
     */
    public function allOrderedByName(): Collection
    {
        return HealthcareProvider::query()->orderBy('name')->get();
    }

    /**
     * {@inheritDoc}
     */
    public function findOrCreateByName(string $name): HealthcareProvider
    {
        $normalised = trim((string) preg_replace('/\s+/u', ' ', $name));

        // The column's case-insensitive collation and unique index make this
        // match "cairo medical center" to "Cairo Medical Center", and
        // firstOrCreate recovers if a concurrent request inserts the same name.
        // Archived providers are included so the unique name is reused.
        $provider = HealthcareProvider::withTrashed()->firstOrCreate(['name' => $normalised]);

        if ($provider->trashed()) {
            $provider->restore();
        }

        return $provider;
    }
}
