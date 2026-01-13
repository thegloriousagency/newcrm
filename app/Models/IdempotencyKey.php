<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdempotencyKey extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'route',
        'method',
        'key',
        'request_hash',
        'response_status',
        'response_body',
        'response_headers',
        'created_at',
        'expires_at',
    ];

    protected $casts = [
        'response_headers' => 'array',
        'created_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * Get the user that owns the idempotency key.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if the idempotency key has expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Cleanup expired idempotency keys.
     */
    public static function cleanupExpired(): int
    {
        return static::where('expires_at', '<', now())->delete();
    }
}
