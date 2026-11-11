<?php

namespace App\Presentation\Http\Controllers\Api;

use App\Domain\Providers\Contracts\HealthcareProviderRepository;
use App\Presentation\Http\Controllers\Controller;
use App\Presentation\Http\Resources\HealthcareProviderResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Healthcare providers already known to the system, offered as suggestions
 * when submitting a claim.
 */
class HealthcareProviderController extends Controller
{
    /**
     * @param  HealthcareProviderRepository  $providers  Source of known providers.
     */
    public function __construct(private readonly HealthcareProviderRepository $providers) {}

    /**
     * List all providers ordered by name.
     */
    public function index(): AnonymousResourceCollection
    {
        return HealthcareProviderResource::collection($this->providers->allOrderedByName());
    }
}
