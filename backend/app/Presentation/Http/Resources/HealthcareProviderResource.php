<?php

namespace App\Presentation\Http\Resources;

use App\Domain\Providers\Models\HealthcareProvider;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON representation of a healthcare provider.
 *
 * @property-read HealthcareProvider $resource
 */
class HealthcareProviderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
        ];
    }
}
