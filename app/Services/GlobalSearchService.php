<?php

namespace App\Services;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use App\Models\User;

class GlobalSearchService
{
    public function search(string $query, User $user, int $limit = 5): array
    {
        $query = trim($query);

        if ($query === '') {
            return [
                'clients' => [],
                'projects' => [],
                'tasks' => [],
            ];
        }

        return [
            'clients' => $this->searchClients($query, $user, $limit),
            'projects' => $this->searchProjects($query, $user, $limit),
            'tasks' => $this->searchTasks($query, $user, $limit),
        ];
    }

    protected function searchClients(string $query, User $user, int $limit): array
    {
        $builder = Client::search($query)
            ->take($limit)
            ->query(fn ($clientQuery) => $clientQuery->accessibleTo($user));

        if ($this->usesMeilisearch()) {
            $builder->where('visible_to_user_ids', $user->id);
        }

        return $builder->get()->map(function (Client $client) {
            $status = $client->status instanceof ClientStatus ? $client->status : null;

            return [
                'id' => $client->id,
                'title' => $client->name,
                'subtitle' => $client->email ?: $client->phone,
                'url' => route('clients.show', $client),
                'badge' => $status
                    ? ['label' => $status->label(), 'color' => $status->color()]
                    : null,
                'type' => 'client',
            ];
        })->all();
    }

    protected function searchProjects(string $query, User $user, int $limit): array
    {
        $builder = Project::search($query)
            ->take($limit)
            ->query(fn ($projectQuery) => $projectQuery->accessibleTo($user)->with('client:id,name'));

        if ($this->usesMeilisearch()) {
            $builder->where('visible_to_user_ids', $user->id);
        }

        return $builder->get()->map(function (Project $project) {
            $status = $project->status instanceof ProjectStatus ? $project->status : null;
            $subtitle = $project->client?->name;

            return [
                'id' => $project->id,
                'title' => $project->name,
                'subtitle' => $subtitle,
                'url' => route('projects.show', $project),
                'badge' => $status
                    ? ['label' => $status->label(), 'color' => $status->color()]
                    : null,
                'type' => 'project',
            ];
        })->all();
    }

    protected function searchTasks(string $query, User $user, int $limit): array
    {
        $builder = Task::search($query)
            ->take($limit)
            ->query(fn ($taskQuery) => $taskQuery->where('user_id', $user->id)->with('project:id,name'));

        if ($this->usesMeilisearch()) {
            $builder->where('owner_user_id', $user->id);
        }

        return $builder->get()->map(function (Task $task) {
            $status = $task->status instanceof TaskStatus ? $task->status : null;
            $subtitle = $task->project?->name;

            if ($task->due_date) {
                $subtitle = trim(($subtitle ? $subtitle . ' · ' : '') . $task->due_date->toFormattedDateString());
            }

            return [
                'id' => $task->id,
                'title' => $task->title,
                'subtitle' => $subtitle,
                'url' => $this->taskUrl($task),
                'badge' => $status
                    ? ['label' => $status->label(), 'color' => $status->color()]
                    : null,
                'type' => 'task',
            ];
        })->all();
    }

    protected function taskUrl(Task $task): string
    {
        if ($task->status === TaskStatus::INBOX) {
            return route('tasks.inbox', ['search' => $task->title]);
        }

        if ($task->status === TaskStatus::COMPLETED) {
            return route('tasks.completed', ['search' => $task->title]);
        }

        if ($task->status === TaskStatus::CANCELLED) {
            return route('tasks.all', [
                'status' => TaskStatus::CANCELLED->value,
                'search' => $task->title,
            ]);
        }

        return route('tasks.all', ['search' => $task->title]);
    }

    protected function usesMeilisearch(): bool
    {
        return config('scout.driver') === 'meilisearch';
    }
}
