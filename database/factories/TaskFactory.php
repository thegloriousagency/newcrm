<?php

namespace Database\Factories;

use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\TaskPriority;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        $statusPool = [
            TaskStatus::TODO,
            TaskStatus::TODO,
            TaskStatus::TODO,
            TaskStatus::TODO,
            TaskStatus::TODO,
            TaskStatus::TODO,
            TaskStatus::TODO,
            TaskStatus::TODO,
            TaskStatus::TODO,
            TaskStatus::TODO,
            TaskStatus::IN_PROGRESS,
            TaskStatus::IN_PROGRESS,
            TaskStatus::IN_PROGRESS,
            TaskStatus::IN_PROGRESS,
            TaskStatus::INBOX,
            TaskStatus::INBOX,
            TaskStatus::COMPLETED,
            TaskStatus::COMPLETED,
            TaskStatus::COMPLETED,
            TaskStatus::CANCELLED,
        ];

        $priorityPool = [
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::NONE,
            TaskPriority::MEDIUM,
            TaskPriority::MEDIUM,
            TaskPriority::MEDIUM,
            TaskPriority::MEDIUM,
            TaskPriority::MEDIUM,
            TaskPriority::MEDIUM,
            TaskPriority::MEDIUM,
            TaskPriority::MEDIUM,
            TaskPriority::MEDIUM,
            TaskPriority::MEDIUM,
            TaskPriority::MEDIUM,
            TaskPriority::MEDIUM,
            TaskPriority::MEDIUM,
            TaskPriority::MEDIUM,
            TaskPriority::MEDIUM,
            TaskPriority::LOW,
            TaskPriority::LOW,
            TaskPriority::LOW,
            TaskPriority::LOW,
            TaskPriority::LOW,
            TaskPriority::LOW,
            TaskPriority::LOW,
            TaskPriority::LOW,
            TaskPriority::LOW,
            TaskPriority::LOW,
            TaskPriority::HIGH,
            TaskPriority::HIGH,
            TaskPriority::HIGH,
            TaskPriority::HIGH,
            TaskPriority::URGENT,
        ];

        $tagPool = ['urgent', 'client-facing', 'internal', 'research', 'development', 'design', 'meeting', 'review'];

        $status = fake()->randomElement($statusPool);
        $priority = fake()->randomElement($priorityPool);

        $dueDate = fake()->optional(0.7)->dateTimeBetween('-1 day', '+30 days');
        $startDate = null;
        if ($dueDate && fake()->boolean(30)) {
            $startDate = fake()->dateTimeBetween('-1 month', $dueDate);
        }

        $completedAt = null;
        if ($status === TaskStatus::COMPLETED) {
            $completedAt = fake()->dateTimeBetween('-30 days', 'now');
        }

        $tags = fake()->optional(0.4)->randomElements(
            $tagPool,
            fake()->numberBetween(1, 3)
        );

        return [
            'title' => fake()->sentence(fake()->numberBetween(5, 10)),
            'description' => fake()->optional(0.7)->paragraph(),
            'status' => $status,
            'priority' => $priority,
            'user_id' => User::factory(),
            'project_id' => fake()->boolean(60) ? Project::factory() : null,
            'due_date' => $dueDate,
            'start_date' => $startDate,
            'completed_at' => $completedAt,
            'order' => fake()->numberBetween(0, 100),
            'tags' => $tags,
        ];
    }

    public function inbox(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TaskStatus::INBOX,
            'due_date' => null,
            'project_id' => null,
        ]);
    }

    public function dueToday(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TaskStatus::TODO,
            'due_date' => today(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TaskStatus::TODO,
            'due_date' => fake()->dateTimeBetween('-7 days', '-1 day'),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TaskStatus::COMPLETED,
            'completed_at' => fake()->dateTimeBetween('-30 days', 'now'),
        ]);
    }

    public function highPriority(): static
    {
        return $this->state(fn (array $attributes) => [
            'priority' => TaskPriority::HIGH,
        ]);
    }
}
