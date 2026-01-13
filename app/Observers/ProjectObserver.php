<?php

namespace App\Observers;

use App\Domain\Project\Models\Project;
use App\Domain\Shared\Models\Activity;

class ProjectObserver
{
    public function created(Project $project): void
    {
        Activity::create([
            'type' => 'created',
            'subject_type' => Project::class,
            'subject_id' => $project->id,
            'causer_id' => auth()->id(),
            'description' => "Project '{$project->name}' was created",
            'properties' => [
                'attributes' => $project->toArray(),
            ],
        ]);
    }

    public function updated(Project $project): void
    {
        Activity::create([
            'type' => 'updated',
            'subject_type' => Project::class,
            'subject_id' => $project->id,
            'causer_id' => auth()->id(),
            'description' => "Project '{$project->name}' was updated",
            'properties' => [
                'old' => $project->getOriginal(),
                'attributes' => $project->getChanges(),
            ],
        ]);
    }

    public function deleted(Project $project): void
    {
        Activity::create([
            'type' => 'deleted',
            'subject_type' => Project::class,
            'subject_id' => $project->id,
            'causer_id' => auth()->id(),
            'description' => "Project '{$project->name}' was deleted",
        ]);
    }
}
