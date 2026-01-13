<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Webhook;
use Illuminate\Database\Eloquent\Factories\Factory;

class WebhookFactory extends Factory
{
    protected $model = Webhook::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'url' => 'https://example.com/webhook',
            'events' => ['client.created', 'payment.received'],
            'secret' => $this->faker->sha256,
            'active' => true,
            'failed_attempts' => 0,
        ];
    }
}
