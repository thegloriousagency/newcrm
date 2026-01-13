<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\TaskPriority;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use App\Domain\Task\Services\TaskService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\BulkCompleteTasksRequest;
use App\Http\Requests\Task\BulkUpdateTasksRequest;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Enum;

class TaskController extends Controller
{
    protected array $allowedIncludes = [
        'project',
        'owner',
        'creator',
        'updater',
    ];

    protected array $allowedSorts = [
        'due_date',
        'priority',
        'status',
        'created_at',
        'title',
    ];

    public function index(Request $request)
    {
        $query = Task::query()->where('user_id', $request->user()->id);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->input('project_id'));
        }

        if ($request->filled('due_date')) {
            $dueDateFilter = $request->input('due_date');

            if ($dueDateFilter === 'today') {
                $query->whereDate('due_date', today());
            } elseif ($dueDateFilter === 'tomorrow') {
                $query->whereDate('due_date', today()->addDay());
            } elseif ($dueDateFilter === 'this_week') {
                $query->whereBetween('due_date', [
                    today()->toDateString(),
                    today()->addDays(7)->toDateString(),
                ]);
            } elseif ($dueDateFilter === 'overdue') {
                $query->overdue();
            }
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $includes = $this->parseIncludes($request);
        if (! empty($includes)) {
            $query->with($includes);
        }

        $sort = $request->input('sort', 'created_at');
        $order = $request->input('order', 'desc');
        if (in_array($sort, $this->allowedSorts, true)) {
            $query->orderBy($sort, $order === 'asc' ? 'asc' : 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $perPage = (int) $request->input('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $tasks = $query->paginate($perPage);

        return TaskResource::collection($tasks);
    }

    public function store(StoreTaskRequest $request)
    {
        $task = Task::create($request->validated());
        $task->load($this->parseIncludes($request));

        return (new TaskResource($task))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Task $task)
    {
        $this->authorize('view', $task);
        $task->load($this->parseIncludes($request));

        return new TaskResource($task);
    }

    public function update(UpdateTaskRequest $request, Task $task)
    {
        $this->authorize('update', $task);

        $task->update($request->validated());
        $task = $task->fresh()->load($this->parseIncludes($request));

        return new TaskResource($task);
    }

    public function destroy(Request $request, Task $task)
    {
        $this->authorize('delete', $task);

        app(TaskService::class)->delete($request->user(), $task);

        return response()->json([
            'success' => true,
            'message' => 'Task deleted successfully.',
        ]);
    }

    public function restore(int $id)
    {
        $task = Task::withTrashed()->findOrFail($id);
        $this->authorize('update', $task);
        $task->restore();

        return new TaskResource($task->fresh());
    }

    public function complete(Task $task)
    {
        $this->authorize('update', $task);

        app(TaskService::class)->complete(auth()->user(), $task);

        return new TaskResource($task->fresh()->load($this->parseIncludes(request())));
    }

    public function reopen(Task $task)
    {
        $this->authorize('update', $task);

        app(TaskService::class)->reopen(auth()->user(), $task);

        return new TaskResource($task->fresh()->load($this->parseIncludes(request())));
    }

    public function updateStatus(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'status' => ['required', new Enum(TaskStatus::class)],
        ]);

        app(TaskService::class)->updateStatus($request->user(), $task, $validated['status']);

        return new TaskResource($task->fresh());
    }

    public function updatePriority(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'priority' => ['required', new Enum(TaskPriority::class)],
        ]);

        app(TaskService::class)->updatePriority($request->user(), $task, $validated['priority']);

        return new TaskResource($task->fresh());
    }

    public function inbox(Request $request)
    {
        $query = Task::query()
            ->where('user_id', $request->user()->id)
            ->inbox()
            ->orderBy('created_at', 'desc');

        $tasks = $query->paginate($request->input('per_page', 15));

        return TaskResource::collection($tasks);
    }

    public function today(Request $request)
    {
        $query = Task::query()
            ->where('user_id', $request->user()->id)
            ->today()
            ->with('project')
            ->orderBy('priority', 'desc')
            ->orderBy('due_date', 'asc');

        $tasks = $query->paginate($request->input('per_page', 15));

        return TaskResource::collection($tasks);
    }

    public function upcoming(Request $request)
    {
        $query = Task::query()
            ->where('user_id', $request->user()->id)
            ->upcoming()
            ->whereNotIn('status', [TaskStatus::COMPLETED, TaskStatus::CANCELLED])
            ->orderBy('due_date', 'asc');

        $tasks = $query->paginate($request->input('per_page', 15));

        return TaskResource::collection($tasks);
    }

    public function overdue(Request $request)
    {
        $query = Task::query()
            ->where('user_id', $request->user()->id)
            ->overdue()
            ->orderBy('due_date', 'asc');

        $tasks = $query->paginate($request->input('per_page', 15));

        return TaskResource::collection($tasks);
    }

    public function noProject(Request $request)
    {
        $query = Task::query()
            ->where('user_id', $request->user()->id)
            ->noProject()
            ->where('status', '!=', TaskStatus::COMPLETED)
            ->orderByRaw('due_date is null')
            ->orderBy('due_date', 'asc');

        $tasks = $query->paginate($request->input('per_page', 15));

        return TaskResource::collection($tasks);
    }

    public function byProject(Request $request)
    {
        $userId = $request->user()->id;

        $projects = Project::query()
            ->whereHas('tasks', fn ($query) => $query->where('user_id', $userId))
            ->with([
                'tasks' => fn ($query) => $query
                    ->where('user_id', $userId)
                    ->orderBy('due_date', 'asc')
                    ->orderBy('created_at', 'desc'),
            ])
            ->withCount([
                'tasks as tasks_count' => fn ($query) => $query
                    ->where('user_id', $userId)
                    ->where('status', '!=', TaskStatus::COMPLETED),
                'tasks as completed_tasks_count' => fn ($query) => $query
                    ->where('user_id', $userId)
                    ->where('status', TaskStatus::COMPLETED),
            ])
            ->orderBy('name')
            ->get();

        $noProjectTasks = Task::query()
            ->where('user_id', $userId)
            ->noProject()
            ->orderByRaw('due_date is null')
            ->orderBy('due_date', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'projects' => $projects->map(function (Project $project) {
                return [
                    'id' => $project->id,
                    'name' => $project->name,
                    'tasks' => TaskResource::collection($project->tasks)->resolve(),
                    'tasks_count' => $project->tasks_count,
                    'completed_tasks_count' => $project->completed_tasks_count,
                ];
            })->values(),
            'no_project' => [
                'tasks' => TaskResource::collection($noProjectTasks)->resolve(),
                'tasks_count' => $noProjectTasks->count(),
            ],
        ]);
    }

    public function bulkUpdate(BulkUpdateTasksRequest $request)
    {
        $updated = [];
        $failed = [];

        DB::transaction(function () use ($request, &$updated, &$failed) {
            foreach ($request->input('items') as $item) {
                $task = Task::find($item['id']);

                if (!$task) {
                    $failed[] = [
                        'id' => $item['id'],
                        'error' => 'Task not found.',
                    ];
                    continue;
                }

                // Check authorization
                if (!$request->user()->can('update', $task)) {
                    $failed[] = [
                        'id' => $item['id'],
                        'error' => 'Not authorized to update this task.',
                    ];
                    continue;
                }

                // Prepare update data
                $updateData = [];
                if (isset($item['status'])) {
                    $updateData['status'] = $item['status'];
                }
                if (isset($item['priority'])) {
                    $updateData['priority'] = $item['priority'];
                }
                if (array_key_exists('due_date', $item)) {
                    $updateData['due_date'] = $item['due_date'];
                }
                if (array_key_exists('project_id', $item)) {
                    $updateData['project_id'] = $item['project_id'];
                }

                if (!empty($updateData)) {
                    $task->update($updateData);
                    $updated[] = $task->fresh();
                }
            }
        });

        return response()->json([
            'updated' => TaskResource::collection(collect($updated)),
            'failed' => $failed,
            'counts' => [
                'updated' => count($updated),
                'failed' => count($failed),
            ],
        ]);
    }

    public function bulkComplete(BulkCompleteTasksRequest $request)
    {
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($request, &$updated, &$skipped) {
            $tasks = Task::whereIn('id', $request->input('ids'))->get();

            foreach ($tasks as $task) {
                // Check authorization
                if (!$request->user()->can('update', $task)) {
                    $skipped++;
                    continue;
                }

                // Skip already completed tasks
                if ($task->isCompleted()) {
                    $skipped++;
                    continue;
                }

                $task->markComplete();
                $updated++;
            }
        });

        return response()->json([
            'updated' => $updated,
            'skipped' => $skipped,
        ]);
    }

    public function completed(Request $request)
    {
        $query = Task::query()
            ->where('user_id', $request->user()->id)
            ->completed()
            ->orderBy('completed_at', 'desc');

        $includes = $this->parseIncludes($request);
        if (!empty($includes)) {
            $query->with($includes);
        }

        $perPage = (int) $request->input('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $tasks = $query->paginate($perPage);

        return TaskResource::collection($tasks);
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
