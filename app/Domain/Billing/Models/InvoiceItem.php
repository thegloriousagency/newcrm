<?php

namespace App\Domain\Billing\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvoiceItem extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\InvoiceItemFactory::new();
    }

    protected $fillable = [
        'invoice_id',
        'description',
        'quantity',
        'unit_price',
        'tax_rate',
        'line_subtotal',
        'line_tax',
        'line_total',
        'sort_order',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'line_subtotal' => 'decimal:2',
        'line_tax' => 'decimal:2',
        'line_total' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * Check if this is a fixed amount line item (no quantity/unit price).
     */
    public function isFixedAmount(): bool
    {
        // Use == instead of === because decimal casting converts to string '0.00'
        return $this->quantity == 0 || $this->unit_price == 0;
    }

    /**
     * Calculate line totals based on quantity, unit price, or fixed amount.
     * Note: Tax is calculated at the invoice level, not per line item.
     */
    public function calculateTotals(): void
    {
        // If it's a fixed amount item, use line_total as-is
        if ($this->isFixedAmount()) {
            // For fixed amount items, line_total is already set by the user
            $this->line_subtotal = (float)$this->line_total;
            $this->line_tax = 0; // Tax calculated at invoice level
            // line_total stays as-is (the fixed amount entered by user)
        } else {
            // Standard calculation: quantity × unit_price
            // Cast to float to ensure decimal-cast properties multiply correctly
            $this->line_subtotal = (float)$this->quantity * (float)$this->unit_price;
            $this->line_tax = 0; // Tax calculated at invoice level
            $this->line_total = $this->line_subtotal; // No tax on individual lines
        }
    }
}
