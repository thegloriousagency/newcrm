<?php

namespace App\Policies;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Models\Activity;
use App\Domain\Task\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class ActivityPolicy
{
    /**
     * Determine if the user can view any activities.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine if the user can view the activity.
     */
    public function view(User $user, Activity $activity): bool
    {
        // User can view activity if they can view the subject
        $subject = $activity->subject;

        if (!$subject) {
            return false;
        }

        // Check authorization based on subject type
        if ($subject instanceof Client) {
            return Gate::allows('view', $subject);
        }

        if ($subject instanceof Project) {
            return Gate::allows('view', $subject);
        }

        if ($subject instanceof Task) {
            return Gate::allows('view', $subject);
        }

        // For any other subject types, deny by default
        return false;
    }
}
