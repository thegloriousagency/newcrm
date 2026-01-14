<?php

namespace App\Domain\Project\Models;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Payment;
use App\Domain\Shared\Enums\ProjectPriority;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Domain\Shared\Models\Activity;
use App\Domain\Shared\Models\Tag;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use App\Domain\Project\Models\ProjectNote;
use App\Models\User;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Scout\Searchable;

class Project extends Model
{
    use HasFactory, SoftDeletes, Searchable;

    protected $fillable = [
        'client_id',
        'name',
        'slug',
        'code',
        'description',
        'status',
        'priority',
        'start_date',
        'end_date',
        'deadline',
        'budget',
        'actual_cost',
        'estimated_hours',
        'hourly_rate',
        'currency',
        'project_manager_id',
        'metadata',
        'notes',
        'logo',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'metadata' => 'array',
        'status' => ProjectStatus::class,
        'priority' => ProjectPriority::class,
        'start_date' => 'date',
        'end_date' => 'date',
        'deadline' => 'date',
        'budget' => 'decimal:2',
        'actual_cost' => 'decimal:2',
        'estimated_hours' => 'decimal:2',
        'hourly_rate' => 'decimal:2',
        'currency' => \App\Domain\Shared\Enums\Currency::class,
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($project) {
            if (empty($project->slug)) {
                $project->slug = Str::slug($project->name);
            }
            if (empty($project->code)) {
                $project->code = 'PROJ-' . date('Y') . '-' . str_pad(static::count() + 1, 4, '0', STR_PAD_LEFT);
            }
            if (empty($project->created_by) && auth()->id()) {
                $project->created_by = auth()->id();
            }
        });

        static::updating(function ($project) {
            $project->updated_by = auth()->id();
        });
    }

    protected static function newFactory()
    {
        return ProjectFactory::new();
    }

    public function searchableAs(): string
    {
        return 'projects_index';
    }

    public function toSearchableArray(): array
    {
        $teamIds = $this->team?->pluck('id') ?? collect();
        $visibleToUserIds = collect([$this->project_manager_id, $this->created_by])
            ->merge($teamIds)
            ->filter()
            ->unique()
            ->values()
            ->all();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'status' => $this->status?->value ?? $this->status,
            'priority' => $this->priority?->value ?? $this->priority,
            'client_name' => $this->client?->name,
            'visible_to_user_ids' => $visibleToUserIds,
        ];
    }

    protected function makeAllSearchableUsing($query)
    {
        return $query->with([
            'client:id,name',
            'team:id',
            'projectManager:id',
            'creator:id',
        ]);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function projectManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'project_manager_id');
    }

    public function team(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_user')
            ->using(ProjectUser::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(\App\Domain\Billing\Models\Invoice::class);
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

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ProjectNote::class);
    }

    public function scopeAccessibleTo($query, User $user)
    {
        return $query->where(function ($query) use ($user) {
            $query->where('project_manager_id', $user->id)
                ->orWhere('created_by', $user->id)
                ->orWhereExists(function ($subquery) use ($user) {
                    $subquery->selectRaw('1')
                        ->from('project_user')
                        ->whereColumn('project_user.project_id', 'projects.id')
                        ->where('project_user.user_id', $user->id);
                });
        });
    }

    public function getTotalPaidAttribute(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function getOutstandingBalanceAttribute(): float
    {
        $budget = (float) ($this->budget ?? 0);
        return $budget - $this->total_paid;
    }

    public function getTasksCountAttribute(): int
    {
        return $this->tasks()
            ->where('status', '!=', TaskStatus::COMPLETED)
            ->count();
    }

    public function getCompletedTasksCountAttribute(): int
    {
        return $this->tasks()
            ->where('status', TaskStatus::COMPLETED)
            ->count();
    }

    public function getPaymentProgressAttribute(): float
    {
        $budget = (float) ($this->budget ?? 0);
        if ($budget <= 0) {
            return 0.0;
        }

        return ($this->total_paid / $budget) * 100;
    }

    public function isFullyPaid(): bool
    {
        return $this->outstanding_balance <= 0;
    }

    public function scopeActive($query)
    {
        return $query->where('status', ProjectStatus::IN_PROGRESS);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', ProjectStatus::COMPLETED);
    }

    public function scopeOverdue($query)
    {
        return $query->where('deadline', '<', now())
            ->whereNotIn('status', [ProjectStatus::COMPLETED, ProjectStatus::CANCELLED]);
    }

    /**
     * Get the URL for the project's logo
     */
    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo) {
            return null;
        }
        return asset('storage/logos/projects/' . $this->logo);
    }

    /**
     * Get the URL for the project's logo thumbnail
     */
    public function getLogoThumbUrlAttribute(): ?string
    {
        if (!$this->logo) {
            return null;
        }
        return asset('storage/logos/projects/thumbs/' . $this->logo);
    }

    /**
     * Get the project's initials (for avatar fallback)
     */
    public function getInitialsAttribute(): string
    {
        $words = explode(' ', $this->name);
        if (count($words) >= 2) {
            return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
        }
        return strtoupper(substr($this->name, 0, 2));
    }

    /**
     * Delete the project's logo from storage
     */
    public function deleteOldLogo(): void
    {
        if ($this->logo) {
            Storage::disk('public')->delete('logos/projects/' . $this->logo);
            Storage::disk('public')->delete('logos/projects/thumbs/' . $this->logo);
        }
    }
}
