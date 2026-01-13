<?php

namespace App\Domain\Project\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ProjectUser extends Pivot
{
    protected $table = 'project_user';

    protected static function booted(): void
    {
        static::created(fn (ProjectUser $pivot) => $pivot->refreshSearchIndexes());
        static::updated(fn (ProjectUser $pivot) => $pivot->refreshSearchIndexes());
        static::deleted(fn (ProjectUser $pivot) => $pivot->refreshSearchIndexes());
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    protected function refreshSearchIndexes(): void
    {
        $project = $this->project()->with('client')->first();

        if ($project) {
            $project->searchable();
            if ($project->client) {
                $project->client->searchable();
            }
        }
    }
}
