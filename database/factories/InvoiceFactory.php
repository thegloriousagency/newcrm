<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domain\Billing\Models\Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = \App\Domain\Billing\Models\Invoice::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $issueDate = fake()->optional(0.7)->dateTimeBetween('-3 months', 'now');

        return [
            'project_id' => \App\Domain\Project\Models\Project::factory(),
            'client_id' => \App\Domain\Client\Models\Client::factory(),
            'billing_profile_id' => \App\Domain\Billing\Models\BillingProfile::factory(),
            'number' => null,
            'status' => 'draft',
            'currency' => fake()->randomElement(['CAD', 'USD']),
            'issue_date' => $issueDate,
            'due_date' => $issueDate ? fake()->dateTimeBetween($issueDate, '+30 days') : null,
            'notes' => fake()->optional()->sentence(),
            'client_message' => fake()->optional()->paragraph(),
            'subtotal' => 0,
            'tax_total' => 0,
            'total' => 0,
            'balance_due' => 0,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'draft',
            'number' => null,
            'issue_date' => null,
            'due_date' => null,
        ]);
    }

    public function issued(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'issued',
            'number' => 'INV-' . fake()->year() . '-' . fake()->unique()->numberBetween(1000, 9999),
            'issue_date' => fake()->dateTimeBetween('-2 months', 'now'),
            'due_date' => fake()->dateTimeBetween('now', '+30 days'),
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'paid',
            'number' => 'INV-' . fake()->year() . '-' . fake()->unique()->numberBetween(1000, 9999),
            'issue_date' => fake()->dateTimeBetween('-3 months', '-1 month'),
            'due_date' => fake()->dateTimeBetween('-1 month', 'now'),
            'balance_due' => 0,
        ]);
    }

    public function void(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'void',
            'balance_due' => 0,
        ]);
    }
}
