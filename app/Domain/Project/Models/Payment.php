<?php

namespace App\Domain\Project\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Database\Factories\PaymentFactory;

class Payment extends Model
{
    use HasFactory, SoftDeletes;

    public const METHODS = [
        'bank_transfer',
        'credit_card',
        'cash',
        'check',
        'paypal',
        'other',
    ];

    protected $fillable = [
        'project_id',
        'amount',
        'payment_date',
        'payment_method',
        'reference_number',
        'notes',
        'received_by',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($payment) {
            if (empty($payment->received_by)) {
                $payment->received_by = auth()->id();
            }
            $payment->created_by = auth()->id();
        });

        static::updating(function ($payment) {
            $payment->updated_by = auth()->id();
        });
    }

    protected static function newFactory()
    {
        return PaymentFactory::new();
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeForProject($query, int $projectId)
    {
        return $query->where('project_id', $projectId);
    }

    public function scopeInMonth($query, int $year, int $month)
    {
        return $query->whereYear('payment_date', $year)
            ->whereMonth('payment_date', $month);
    }

    public function scopeInDateRange($query, string $from, string $to)
    {
        return $query->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to);
    }
}
