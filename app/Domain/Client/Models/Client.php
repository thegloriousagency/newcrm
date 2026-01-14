<?php

namespace App\Domain\Client\Models;

use App\Domain\Billing\Models\ClientTax;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ClientType;
use App\Domain\Shared\Models\Activity;
use App\Domain\Shared\Models\Tag;
use App\Models\User;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Scout\Searchable;

class Client extends Model
{
    use HasFactory, SoftDeletes, Searchable;

    protected $fillable = [
        'name',
        'slug',
        'email',
        'phone',
        'website',
        'address',
        'city',
        'state',
        'postal_code',
        'country',
        'type',
        'status',
        'notes',
        'metadata',
        'logo',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'metadata' => 'array',
        'type' => ClientType::class,
        'status' => ClientStatus::class,
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($client) {
            if (empty($client->slug)) {
                $client->slug = Str::slug($client->name);
            }
            $client->created_by = auth()->id();
        });

        static::updating(function ($client) {
            $client->updated_by = auth()->id();
        });
    }

    protected static function newFactory()
    {
        return ClientFactory::new();
    }

    public function searchableAs(): string
    {
        return 'clients_index';
    }

    public function toSearchableArray(): array
    {
        $projectTeamIds = $this->projects
            ? $this->projects->flatMap(fn(Project $project) => $project->team?->pluck('id') ?? collect())
            : collect();

        $visibleToUserIds = collect([$this->created_by, $this->updated_by])
            ->merge($this->projects?->pluck('project_manager_id') ?? collect())
            ->merge($this->projects?->pluck('created_by') ?? collect())
            ->merge($projectTeamIds)
            ->filter()
            ->unique()
            ->values()
            ->all();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status?->value ?? $this->status,
            'type' => $this->type?->value ?? $this->type,
            'visible_to_user_ids' => $visibleToUserIds,
        ];
    }

    protected function makeAllSearchableUsing($query)
    {
        return $query->with([
            'projects:id,client_id,project_manager_id,created_by',
            'projects.team:id',
        ]);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function clientTaxes(): HasMany
    {
        return $this->hasMany(ClientTax::class);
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

    public function scopeActive($query)
    {
        return $query->where('status', ClientStatus::ACTIVE);
    }

    public function scopeCompanies($query)
    {
        return $query->where('type', ClientType::COMPANY);
    }

    public function scopeIndividuals($query)
    {
        return $query->where('type', ClientType::INDIVIDUAL);
    }

    public function scopeAccessibleTo($query, User $user)
    {
        return $query->where(function ($query) use ($user) {
            $query->where('created_by', $user->id)
                ->orWhereHas('projects', fn($projectQuery) => $projectQuery->accessibleTo($user));
        });
    }

    /**
     * Get the URL for the client's logo
     */
    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo) {
            return null;
        }
        return asset('storage/logos/clients/' . $this->logo);
    }

    /**
     * Get the client's default tax rate
     * Falls back to any currently effective tax if no default is set
     */
    public function getDefaultTaxRateAttribute(): float
    {
        // First, try to get the default tax
        $defaultTax = $this->clientTaxes()
            ->default()
            ->currentlyEffective()
            ->first();

        if ($defaultTax) {
            return (float) $defaultTax->rate;
        }

        // Fallback: get any currently effective tax rate
        $effectiveTax = $this->clientTaxes()
            ->currentlyEffective()
            ->first();

        return $effectiveTax ? (float) $effectiveTax->rate : 0.0;
    }

    /**
     * Get the client's default tax label
     * Falls back to any currently effective tax label if no default is set
     */
    public function getDefaultTaxLabelAttribute(): string
    {
        // First, try to get the default tax
        $defaultTax = $this->clientTaxes()
            ->default()
            ->currentlyEffective()
            ->first();

        if ($defaultTax) {
            return (string) $defaultTax->tax_type;
        }

        // Fallback: get any currently effective tax rate
        $effectiveTax = $this->clientTaxes()
            ->currentlyEffective()
            ->first();

        return $effectiveTax ? (string) $effectiveTax->tax_type : 'Tax';
    }

    /**
     * Get the client's currently effective taxes
     */
    public function getCurrentTaxesAttribute()
    {
        return $this->clientTaxes()
            ->currentlyEffective()
            ->get();
    }

    /**
     * Get the URL for the client's logo thumbnail
     */
    public function getLogoThumbUrlAttribute(): ?string
    {
        if (!$this->logo) {
            return null;
        }
        return asset('storage/logos/clients/thumbs/' . $this->logo);
    }

    /**
     * Get the client's initials (for avatar fallback)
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
     * Delete the client's logo from storage
     */
    public function deleteOldLogo(): void
    {
        if ($this->logo) {
            Storage::disk('public')->delete('logos/clients/' . $this->logo);
            Storage::disk('public')->delete('logos/clients/thumbs/' . $this->logo);
        }
    }
}
