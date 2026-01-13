<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Webhook extends Model
{
    protected $fillable = [
        'user_id',
        'url',
        'events',
        'secret',
        'active',
        'last_triggered_at',
        'failed_attempts',
    ];

    protected $casts = [
        'events' => 'array',
        'active' => 'boolean',
        'last_triggered_at' => 'datetime',
        'failed_attempts' => 'integer',
    ];

    protected $hidden = [
        'secret', // Never expose secret in API responses
    ];

    /**
     * Available webhook events
     */
    public const AVAILABLE_EVENTS = [
        'client.created',
        'client.updated',
        'client.deleted',
        'project.created',
        'project.status_changed',
        'project.completed',
        'task.created',
        'task.completed',
        'task.overdue',
        'payment.received',
        'payment.deleted',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($webhook) {
            if (empty($webhook->secret)) {
                $webhook->secret = Str::random(64);
            }
        });
    }

    /**
     * Get the user that owns the webhook.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the deliveries for this webhook.
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    /**
     * Check if webhook subscribes to an event.
     */
    public function subscribesTo(string $event): bool
    {
        return in_array($event, $this->events);
    }

    /**
     * Increment failed attempts.
     */
    public function incrementFailedAttempts(): void
    {
        $this->increment('failed_attempts');

        // Deactivate after 10 consecutive failures
        if ($this->failed_attempts >= 10) {
            $this->update(['active' => false]);
        }
    }

    /**
     * Reset failed attempts (on successful delivery).
     */
    public function resetFailedAttempts(): void
    {
        $this->update(['failed_attempts' => 0]);
    }

    /**
     * Update last triggered timestamp.
     */
    public function markTriggered(): void
    {
        $this->update(['last_triggered_at' => now()]);
    }
}
