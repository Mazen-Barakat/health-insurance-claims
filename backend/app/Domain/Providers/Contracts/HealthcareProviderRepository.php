<?php

namespace App\Domain\Providers\Contracts;

use App\Domain\Providers\Models\HealthcareProvider;
use Illuminate\Database\Eloquent\Collection;

/**
 * Access to healthcare providers.
 */
interface HealthcareProviderRepository
{
    /**
     * All providers ordered by name.
     *
     * @return Collection<int, HealthcareProvider>
     */
    public function allOrderedByName(): Collection;

    /**
     * The provider with the given name, created if it does not exist yet.
     * Matching ignores letter case and surrounding or repeated whitespace.
     */
    public function findOrCreateByName(string $name): HealthcareProvider;
}
