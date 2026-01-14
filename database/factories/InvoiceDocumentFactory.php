<?php

namespace Database\Factories;

use App\Domain\Billing\Models\InvoiceDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

class InvoiceDocumentFactory extends Factory
{
    protected $model = InvoiceDocument::class;

    public function definition(): array
    {
        return [
            'type' => 'pdf',
            'version' => $this->faker->numberBetween(1, 10),
            'disk' => 'private',
            'path' => $this->faker->filePath(),
            'sha256' => $this->faker->sha256,
            'generated_at' => $this->faker->dateTimeThisYear(),
        ];
    }

    public function pdf(): self
    {
        return $this->state(['type' => 'pdf']);
    }

    public function version(int $version): self
    {
        return $this->state(['version' => $version]);
    }

    public function disk(string $disk): self
    {
        return $this->state(['disk' => $disk]);
    }
}