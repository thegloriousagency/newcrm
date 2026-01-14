<?php

namespace App\Domain\Billing\Models;

use App\Domain\Client\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClientTax extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\ClientTaxFactory::new();
    }

    protected $fillable = [
        'client_id',
        'tax_type',
        'rate',
        'is_default',
        'is_active',
        'description',
        'effective_from',
        'effective_to',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'rate' => 'decimal:3',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'effective_from' => 'datetime',
        'effective_to' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($clientTax) {
            if (auth()->check()) {
                $clientTax->created_by = auth()->id();
            }

            // If this tax is set as default, unset any existing default
            if ($clientTax->is_default) {
                static::where('client_id', $clientTax->client_id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }
        });

        static::updating(function ($clientTax) {
            if (auth()->check()) {
                $clientTax->updated_by = auth()->id();
            }

            // Update existing default tax if this becomes the new default
            if ($clientTax->is_default && $clientTax->isDirty('is_default')) {
                static::where('client_id', $clientTax->client_id)
                    ->where('id', '!=', $clientTax->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Check if this tax is currently effective
     */
    public function isCurrentlyEffective(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $now = now();
        if ($this->effective_from && $this->effective_from->gt($now)) {
            return false;
        }

        if ($this->effective_to && $this->effective_to->lt($now)) {
            return false;
        }

        return true;
    }

    /**
     * Scope a query to only include active taxes
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include default taxes
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /**
     * Scope a query to only include currently effective taxes
     */
    public function scopeCurrentlyEffective($query)
    {
        return $query->active()
            ->where(function ($query) {
                $query->whereNull('effective_from')
                    ->orWhere('effective_from', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('effective_to')
                    ->orWhere('effective_to', '>=', now());
            });
    }
}