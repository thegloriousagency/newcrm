<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domain\Billing\Models\InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    protected $model = \App\Domain\Billing\Models\InvoiceItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->randomFloat(2, 1, 100);
        $unitPrice = fake()->randomFloat(2, 10, 1000);
        $taxRate = fake()->optional(0.8)->randomElement([5, 13, 15]);

        $lineSubtotal = $quantity * $unitPrice;
        $lineTax = $taxRate ? ($lineSubtotal * $taxRate / 100) : 0;
        $lineTotal = $lineSubtotal + $lineTax;

        return [
            'invoice_id' => \App\Domain\Billing\Models\Invoice::factory(),
            'description' => fake()->sentence(),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'tax_rate' => $taxRate,
            'line_subtotal' => $lineSubtotal,
            'line_tax' => $lineTax,
            'line_total' => $lineTotal,
            'sort_order' => 0,
        ];
    }
}
