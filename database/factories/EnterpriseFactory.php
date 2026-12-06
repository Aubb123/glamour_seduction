<?php

namespace Database\Factories;

use App\Enums\Enterprises\EnterpriseStatus;
use App\Models\Enterprise;
use App\Models\GeoDivision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enterprise>
 */
class EnterpriseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'division_id' => fn () => GeoDivision::query()->value('id'),
            'code' => 'ent-'.fake()->unique()->numberBetween(1000, 99999),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+229'.fake()->numerify('########'),
            'website' => 'https://'.fake()->domainName(),
            'status' => fake()->randomElement(EnterpriseStatus::values()),
        ];
    }

    /**
     * État : entreprise active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EnterpriseStatus::Active->value,
        ]);
    }

    /**
     * État : entreprise en attente.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EnterpriseStatus::Pending->value,
        ]);
    }
}