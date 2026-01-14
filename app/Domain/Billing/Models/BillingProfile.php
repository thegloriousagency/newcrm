<?php

namespace App\Domain\Billing\Models;

use App\Domain\Shared\Enums\Currency;
use App\Domain\Shared\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BillingProfile extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\BillingProfileFactory::new();
    }

    protected $fillable = [
        'name',
        'legal_name',
        'email',
        'phone',
        'website',
        'address_line1',
        'address_line2',
        'city',
        'state',
        'postal_code',
        'country',
        'tax_id_label',
        'tax_id_value',
        'default_currency',
        'logo_path',
        'is_default',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'default_currency' => Currency::class,
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($billingProfile) {
            if (auth()->check()) {
                $billingProfile->created_by = auth()->id();
            }
        });

        static::updating(function ($billingProfile) {
            if (auth()->check()) {
                $billingProfile->updated_by = auth()->id();
            }
        });

        static::created(function ($billingProfile) {
            Activity::create([
                'type' => 'created',
                'subject_type' => self::class,
                'subject_id' => $billingProfile->id,
                'causer_id' => auth()->id(),
                'description' => 'Billing profile created',
                'properties' => [
                    'name' => $billingProfile->name,
                    'is_default' => $billingProfile->is_default,
                ],
            ]);
        });

        static::updated(function ($billingProfile) {
            Activity::create([
                'type' => 'updated',
                'subject_type' => self::class,
                'subject_id' => $billingProfile->id,
                'causer_id' => auth()->id(),
                'description' => 'Billing profile updated',
                'properties' => [
                    'name' => $billingProfile->name,
                    'changes' => $billingProfile->getChanges(),
                ],
            ]);
        });

        static::deleted(function ($billingProfile) {
            Activity::create([
                'type' => 'deleted',
                'subject_type' => self::class,
                'subject_id' => $billingProfile->id,
                'causer_id' => auth()->id(),
                'description' => 'Billing profile deleted',
                'properties' => [
                    'name' => $billingProfile->name,
                ],
            ]);
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject');
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? asset('storage/' . $this->logo_path) : null;
    }

    public function getFormattedAddressAttribute(): string
    {
        $parts = array_filter([
            $this->address_line1,
            $this->address_line2,
            $this->city,
            $this->state,
            $this->postal_code,
            $this->country,
        ]);

        return implode(', ', $parts);
    }
}
