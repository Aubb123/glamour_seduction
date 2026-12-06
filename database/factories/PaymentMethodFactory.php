<?php

namespace Database\Factories;

use App\Enums\Payments\Methods\PaymentMethodDriver;
use App\Enums\Payments\Methods\PaymentMethodMode;
use App\Enums\Payments\Methods\PaymentMethodStatus;
use App\Enums\Payments\Methods\PaymentMethodType;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentMethod>
 */
class PaymentMethodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'pm-'.fake()->unique()->numberBetween(1000, 99999),
            'type' => PaymentMethodType::Online->value,
            'driver' => PaymentMethodDriver::Fedapay->value,
            'mode' => PaymentMethodMode::Test->value,
            'key_public' => 'pk_test_'.fake()->unique()->lexify('????????'),
            'others' => ['currency' => 'XOF'],
            'status' => PaymentMethodStatus::Inactive->value,
        ];
    }

    /**
     * État : méthode active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentMethodStatus::Active->value,
        ]);
    }

    /**
     * État : paiement en espèces (sans driver ni clé).
     */
    public function cash(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => PaymentMethodType::Cash->value,
            'driver' => null,
            'key_public' => null,
        ]);
    }
}