<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Models\Activity;
use App\Domain\Task\Models\Task;
use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityResource;
use Illuminate\Http\Request;
use App\Models\User;

class ActivityController extends Controller
{
    protected array $allowedSorts = [
        'created_at',
        'type',
    ];

    public function index(Request $request)
    {
        $this->authorize('viewAny', Activity::class);

        $user = $request->user();
        $query = Activity::query();

        // Scope activities to accessible subjects
        $query->where(function ($q) use ($user) {
            // Get accessible client IDs
            $clientIds = Client::query()->accessibleTo($user)->pluck('id');
            $q->orWhere(function ($subQ) use ($clientIds) {
                $subQ->where('subject_type', Client::class)
                    ->whereIn('subject_id', $clientIds);
            });

            // Get accessible project IDs
            $projectIds = Project::query()->accessibleTo($user)->pluck('id');
            $q->orWhere(function ($subQ) use ($projectIds) {
                $subQ->where('subject_type', Project::class)
                    ->whereIn('subject_id', $projectIds);
            });

            // Get user's task IDs
            $taskIds = Task::where('user_id', $user->id)->pluck('id');
            $q->orWhere(function ($subQ) use ($taskIds) {
                $subQ->where('subject_type', Task::class)
                    ->whereIn('subject_id', $taskIds);
            });
        });

        if ($request->filled('subject_type')) {
            $query->where('subject_type', $request->input('subject_type'));
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->input('subject_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('causer_id')) {
            $query->where('causer_id', $request->input('causer_id'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->input('to'));
        }

        $query->with('causer');

        $sort = $request->input('sort', 'created_at');
        $order = $request->input('order', 'desc');
        if (in_array($sort, $this->allowedSorts, true)) {
            $query->orderBy($sort, $order === 'asc' ? 'asc' : 'desc');
        }

        $activities = $query->paginate($request->input('per_page', 15));

        return ActivityResource::collection($activities);
    }

    public function show(Activity $activity)
    {
        $this->authorize('view', $activity);

        $activity->load('causer');

        return new ActivityResource($activity);
    }
}
