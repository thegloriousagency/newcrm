<?php

namespace App\Policies;

use App\Domain\Project\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    /**
     * Determine if the user can view any projects.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine if the user can view the project.
     */
    public function view(User $user, Project $project): bool
    {
        // User can view if they are project manager, creator, or team member
        return $project->project_manager_id === $user->id
            || $project->created_by === $user->id
            || $project->team()->where('user_id', $user->id)->exists();
    }

    /**
     * Determine if the user can create projects.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine if the user can update the project.
     */
    public function update(User $user, Project $project): bool
    {
        return $project->project_manager_id === $user->id
            || $project->created_by === $user->id
            || $project->team()->where('user_id', $user->id)->exists();
    }

    /**
     * Determine if the user can delete the project.
     */
    public function delete(User $user, Project $project): bool
    {
        return $project->project_manager_id === $user->id
            || $project->created_by === $user->id
            || $project->team()->where('user_id', $user->id)->exists();
    }

    /**
     * Determine if the user can restore the project.
     */
    public function restore(User $user, Project $project): bool
    {
        return $project->project_manager_id === $user->id
            || $project->created_by === $user->id
            || $project->team()->where('user_id', $user->id)->exists();
    }
}
