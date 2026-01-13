<?php

namespace Database\Factories;

use App\Domain\Project\Models\Payment;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'amount' => fake()->randomFloat(2, 500, 50000),
            'payment_date' => fake()->dateTimeBetween('-6 months', 'now'),
            'payment_method' => fake()->randomElement(Payment::METHODS),
            'reference_number' => fake()->optional()->bothify('PAY-####'),
            'notes' => fake()->optional()->sentence(),
            'received_by' => User::factory(),
        ];
    }
}
