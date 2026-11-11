<?php

namespace Tests\Feature\Repositories;

use App\Domain\Providers\Models\HealthcareProvider;
use App\Infrastructure\Repositories\EloquentHealthcareProviderRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Provider name matching against the real database collation.
 */
class EloquentHealthcareProviderRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private EloquentHealthcareProviderRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new EloquentHealthcareProviderRepository;
    }

    public function test_it_creates_a_provider_for_a_new_name(): void
    {
        $provider = $this->repository->findOrCreateByName('Luxor Wellness Clinic');

        $this->assertTrue($provider->exists);
        $this->assertSame('Luxor Wellness Clinic', $provider->name);
    }

    public function test_it_reuses_a_provider_regardless_of_case_and_whitespace(): void
    {
        $existing = HealthcareProvider::factory()->create(['name' => 'Nile Valley Hospital']);

        foreach (['nile valley hospital', '  Nile   Valley  Hospital ', "NILE\tVALLEY HOSPITAL"] as $name) {
            $this->assertSame($existing->id, $this->repository->findOrCreateByName($name)->id);
        }

        $this->assertDatabaseCount('healthcare_providers', 1);
    }

    public function test_it_restores_an_archived_provider_instead_of_duplicating_it(): void
    {
        $archived = HealthcareProvider::factory()->create(['name' => 'Delta Dental Care']);
        $archived->delete();

        $provider = $this->repository->findOrCreateByName('Delta Dental Care');

        $this->assertSame($archived->id, $provider->id);
        $this->assertFalse($provider->trashed());
        $this->assertDatabaseCount('healthcare_providers', 1);
    }

    public function test_it_lists_providers_alphabetically(): void
    {
        HealthcareProvider::factory()->create(['name' => 'Zamalek Diagnostic Laboratory']);
        HealthcareProvider::factory()->create(['name' => 'Alexandria Family Clinic']);
        HealthcareProvider::factory()->create(['name' => 'Maadi Physiotherapy Center']);

        $this->assertSame(
            ['Alexandria Family Clinic', 'Maadi Physiotherapy Center', 'Zamalek Diagnostic Laboratory'],
            $this->repository->allOrderedByName()->pluck('name')->all(),
        );
    }
}
