<?php

namespace App\Domain\Task\Models;

use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\TaskPriority;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Shared\Models\Activity;
use App\Models\User;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;

class Task extends Model
{
    use HasFactory, SoftDeletes, Searchable;

    protected $fillable = [
        'title',
        'description',
        'status',
        'priority',
        'user_id',
        'project_id',
        'due_date',
        'start_date',
        'completed_at',
        'order',
        'tags',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'status' => TaskStatus::class,
        'priority' => TaskPriority::class,
        'due_date' => 'date',
        'start_date' => 'date',
        'completed_at' => 'datetime',
        'tags' => 'array',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Task $task) {
            $authId = auth()->id();
            if (empty($task->user_id) && $authId) {
                $task->user_id = $authId;
            }
            if ($authId) {
                $task->created_by = $authId;
            }
        });

        static::updating(function (Task $task) {
            $authId = auth()->id();
            if ($authId) {
                $task->updated_by = $authId;
            }
        });
    }

    protected static function newFactory()
    {
        return TaskFactory::new();
    }

    public function searchableAs(): string
    {
        return 'tasks_index';
    }

    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status?->value ?? $this->status,
            'priority' => $this->priority?->value ?? $this->priority,
            'due_date' => $this->due_date?->toDateString(),
            'project_name' => $this->project?->name,
            'owner_user_id' => $this->user_id,
            'user_id' => $this->user_id,
        ];
    }

    protected function makeAllSearchableUsing($query)
    {
        return $query->with('project:id,name');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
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

    public function scopeInbox($query)
    {
        return $query->where('status', TaskStatus::INBOX);
    }

    public function scopeTodo($query)
    {
        return $query->where('status', TaskStatus::TODO);
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', TaskStatus::IN_PROGRESS);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', TaskStatus::COMPLETED);
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeToday($query)
    {
        return $query->where(function ($query) {
            $query->whereDate('due_date', today())
                ->orWhere('status', TaskStatus::IN_PROGRESS);
        });
    }

    public function scopeUpcoming($query)
    {
        $start = now()->addDay()->startOfDay();
        $end = now()->addDays(7)->endOfDay();

        return $query->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])
            ->where('status', '!=', TaskStatus::COMPLETED);
    }

    public function scopeOverdue($query)
    {
        return $query->whereDate('due_date', '<', today())
            ->whereNotIn('status', [TaskStatus::COMPLETED, TaskStatus::CANCELLED]);
    }

    public function scopeNoProject($query)
    {
        return $query->whereNull('project_id');
    }

    public function scopeForProject($query, $projectId)
    {
        return $query->where('project_id', $projectId);
    }

    public function getIsOverdueAttribute(): bool
    {
        if (! $this->due_date) {
            return false;
        }

        return $this->due_date->isBefore(now()->startOfDay())
            && ! in_array($this->status, [TaskStatus::COMPLETED, TaskStatus::CANCELLED], true);
    }

    public function getDaysUntilDueAttribute(): ?int
    {
        if (! $this->due_date) {
            return null;
        }

        return now()->startOfDay()->diffInDays($this->due_date->startOfDay(), false);
    }

    public function markComplete(): void
    {
        $this->update([
            'status' => TaskStatus::COMPLETED,
            'completed_at' => now(),
        ]);
    }

    public function markIncomplete(): void
    {
        $this->update([
            'status' => TaskStatus::TODO,
            'completed_at' => null,
        ]);
    }

    public function isCompleted(): bool
    {
        return $this->status === TaskStatus::COMPLETED;
    }
}
