<?php

namespace Database\Factories;

use App\Domain\Providers\Models\HealthcareProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fictional healthcare providers.
 *
 * @extends Factory<HealthcareProvider>
 */
class HealthcareProviderFactory extends Factory
{
    /**
     * The model this factory creates.
     *
     * @var class-string<HealthcareProvider>
     */
    protected $model = HealthcareProvider::class;

    /**
     * Default attribute values.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company().' '.fake()->randomElement(['Clinic', 'Hospital', 'Medical Center']),
        ];
    }
}
