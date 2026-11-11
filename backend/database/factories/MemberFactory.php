<?php

namespace Database\Factories;

use App\Domain\Members\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds fictional members.
 *
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * The model this factory creates.
     *
     * @var class-string<Member>
     */
    protected $model = Member::class;

    /**
     * Default attribute values.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_number' => 'MBR-'.fake()->unique()->numberBetween(200000, 999999),
            'full_name' => fake()->name(),
            'date_of_birth' => fake()->dateTimeBetween('-75 years', '-18 years')->format('Y-m-d'),
            'email' => fake()->unique()->safeEmail(),
        ];
    }
}
