<?php

namespace Database\Factories;

use App\Domain\Billing\Models\ClientTax;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientTaxFactory extends Factory
{
    protected $model = ClientTax::class;

    public function definition(): array
    {
        return [
            'client_id' => \App\Domain\Client\Models\Client::factory(),
            'tax_type' => $this->faker->randomElement(['GST', 'VAT', 'PST', 'HST']),
            'rate' => $this->faker->randomFloat(3, 0, 20),
            'is_default' => false,
            'is_active' => true,
            'description' => $this->faker->optional()->sentence(),
            'effective_from' => null,
            'effective_to' => null,
        ];
    }

    public function default(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_default' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function withEffectiveDates(): static
    {
        return $this->state(fn (array $attributes) => [
            'effective_from' => $this->faker->dateTimeBetween('-1 year', '-1 month'),
            'effective_to' => $this->faker->dateTimeBetween('+1 month', '+1 year'),
        ]);
    }
}