<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Domain\Shared\Models\Tag;
use App\Http\Controllers\Controller;
use App\Http\Requests\Project\BulkStatusUpdateRequest;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Requests\Tag\AttachTagsRequest;
use App\Http\Resources\ActivityResource;
use App\Http\Resources\ProjectResource;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Enum;

class ProjectController extends Controller
{
    protected array $allowedIncludes = [
        'client',
        'team',
        'projectManager',
        'activities',
        'tags',
        'creator',
        'updater',
    ];

    protected array $allowedSorts = [
        'name',
        'status',
        'priority',
        'start_date',
        'end_date',
        'deadline',
        'created_at',
        'updated_at',
    ];

    public function index(Request $request)
    {
        $this->authorize('viewAny', Project::class);

        $query = Project::query()->accessibleTo($request->user());

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }

        if ($request->filled('client_id')) {
            $query->where('client_id', $request->input('client_id'));
        }

        if ($request->filled('project_manager_id')) {
            $query->where('project_manager_id', $request->input('project_manager_id'));
        }

        if ($request->filled('overdue') && filter_var($request->input('overdue'), FILTER_VALIDATE_BOOLEAN)) {
            $query->overdue();
        }

        if ($request->filled('has_outstanding_balance') && filter_var($request->input('has_outstanding_balance'), FILTER_VALIDATE_BOOLEAN)) {
            $query->whereHas('payments', function ($subquery) {
                $subquery->selectRaw('project_id, SUM(amount) as total')
                    ->groupBy('project_id')
                    ->havingRaw('SUM(amount) < projects.budget');
            })->orWhereDoesntHave('payments')->where('budget', '>', 0);
        }

        $includes = $this->parseIncludes($request);
        if (! empty($includes)) {
            $query->with($includes);
        }

        $sort = $request->input('sort', 'created_at');
        $order = $request->input('order', 'desc');
        if (in_array($sort, $this->allowedSorts, true)) {
            $query->orderBy($sort, $order === 'asc' ? 'asc' : 'desc');
        }

        $projects = $query->paginate($request->input('per_page', 15));

        return ProjectResource::collection($projects);
    }

    public function store(StoreProjectRequest $request)
    {
        $this->authorize('create', Project::class);

        $project = Project::create($request->validated());
        $project->load($this->parseIncludes($request));

        return (new ProjectResource($project))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        $project->load($this->parseIncludes($request));

        return new ProjectResource($project);
    }

    public function update(UpdateProjectRequest $request, Project $project)
    {
        $this->authorize('update', $project);

        $project->update($request->validated());
        $project = $project->fresh()->load($this->parseIncludes($request));

        return new ProjectResource($project);
    }

    public function destroy(Project $project)
    {
        $this->authorize('delete', $project);

        $project->delete();

        return response()->json([
            'success' => true,
            'message' => 'Project deleted successfully.',
        ]);
    }

    public function restore(int $id)
    {
        $project = Project::withTrashed()->findOrFail($id);
        $this->authorize('restore', $project);

        $project->restore();

        return new ProjectResource($project);
    }

    public function updateStatus(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'status' => ['required', new Enum(ProjectStatus::class)],
        ]);

        $project->update(['status' => $validated['status']]);

        return new ProjectResource($project->fresh());
    }

    public function addTeamMember(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'role' => ['nullable', 'in:member,lead,observer'],
        ]);

        $project->team()->syncWithoutDetaching([
            $validated['user_id'] => ['role' => $validated['role'] ?? 'member'],
        ]);

        $project->load('team');

        return new ProjectResource($project);
    }

    public function removeTeamMember(Project $project, int $user)
    {
        $this->authorize('update', $project);

        $project->team()->detach($user);

        return response()->json([
            'success' => true,
            'message' => 'Team member removed successfully.',
        ]);
    }

    public function activities(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        $activities = $project->activities()
            ->with('causer')
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 15));

        return ActivityResource::collection($activities);
    }

    public function uploadLogo(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $request->validate([
            'logo' => 'required|image|mimes:jpeg,jpg,png,svg,webp|max:2048',
        ]);

        // Delete old logo if exists
        if ($project->logo) {
            $project->deleteOldLogo();
        }

        // Upload new logo
        $imageService = new ImageUploadService();
        $logoFilename = $imageService->uploadLogo($request->file('logo'), 'project', $project->id);

        $project->update(['logo' => $logoFilename]);

        return new ProjectResource($project);
    }

    public function deleteLogo(Project $project)
    {
        $this->authorize('update', $project);

        if ($project->logo) {
            $project->deleteOldLogo();
            $project->update(['logo' => null]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Logo deleted successfully.',
        ]);
    }

    public function bulkStatusUpdate(BulkStatusUpdateRequest $request)
    {
        $updated = [];
        $failed = [];

        DB::transaction(function () use ($request, &$updated, &$failed) {
            foreach ($request->input('items') as $item) {
                $project = Project::find($item['id']);

                if (!$project) {
                    $failed[] = [
                        'id' => $item['id'],
                        'error' => 'Project not found.',
                    ];
                    continue;
                }

                // Check authorization
                if (!$request->user()->can('update', $project)) {
                    $failed[] = [
                        'id' => $item['id'],
                        'error' => 'Not authorized to update this project.',
                    ];
                    continue;
                }

                $project->update(['status' => $item['status']]);
                $updated[] = $project->fresh();
            }
        });

        return response()->json([
            'updated' => ProjectResource::collection(collect($updated)),
            'failed' => $failed,
            'counts' => [
                'updated' => count($updated),
                'failed' => count($failed),
            ],
        ]);
    }

    public function tasks(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        $query = $project->tasks();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        $includes = [];
        if ($request->filled('include')) {
            $allowedTaskIncludes = ['owner', 'creator', 'updater'];
            $includes = collect(explode(',', $request->input('include')))
                ->map(fn($inc) => trim($inc))
                ->filter()
                ->intersect($allowedTaskIncludes)
                ->values()
                ->all();
        }

        if (!empty($includes)) {
            $query->with($includes);
        }

        $perPage = (int) $request->input('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $tasks = $query->orderBy('due_date', 'asc')->paginate($perPage);

        return \App\Http\Resources\TaskResource::collection($tasks);
    }

    public function attachTags(AttachTagsRequest $request, Project $project)
    {
        $this->authorize('update', $project);

        $tagIds = Tag::whereIn('name', $request->input('tags'))->pluck('id');
        $project->tags()->syncWithoutDetaching($tagIds);

        $project->load('tags');

        return new ProjectResource($project);
    }

    protected function parseIncludes(Request $request): array
    {
        $includes = collect(explode(',', (string) $request->input('include')))
            ->map(fn (string $include) => trim($include))
            ->filter()
            ->intersect($this->allowedIncludes)
            ->values();

        return $includes->all();
    }
}
