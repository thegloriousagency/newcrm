<?php

namespace Tests\Feature\Api;

use App\Domain\Project\Models\Payment;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase6FiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_filter_projects_by_overdue()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $overdueProject = Project::factory()->create([
            'created_by' => $user->id,
            'deadline' => now()->subDays(5),
            'status' => ProjectStatus::IN_PROGRESS,
        ]);

        $onTimeProject = Project::factory()->create([
            'created_by' => $user->id,
            'deadline' => now()->addDays(5),
            'status' => ProjectStatus::IN_PROGRESS,
        ]);

        $response = $this->getJson('/api/v1/projects?overdue=true');

        $response->assertOk();
        $response->assertJsonFragment(['id' => $overdueProject->id]);
        $response->assertJsonMissing(['id' => $onTimeProject->id]);
    }

    public function test_filter_projects_by_outstanding_balance()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $projectWithBalance = Project::factory()->create([
            'created_by' => $user->id,
            'budget' => 10000,
        ]);
        Payment::factory()->create([
            'project_id' => $projectWithBalance->id,
            'amount' => 5000,
        ]);

        $fullyPaidProject = Project::factory()->create([
            'created_by' => $user->id,
            'budget' => 10000,
        ]);
        Payment::factory()->create([
            'project_id' => $fullyPaidProject->id,
            'amount' => 10000,
        ]);

        $response = $this->getJson('/api/v1/projects?has_outstanding_balance=true');

        $response->assertOk();
        $response->assertJsonFragment(['id' => $projectWithBalance->id]);
    }

    public function test_filter_payments_by_date_range()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = Project::factory()->create(['created_by' => $user->id]);

        $oldPayment = Payment::factory()->create([
            'project_id' => $project->id,
            'payment_date' => '2025-01-01',
        ]);

        $recentPayment = Payment::factory()->create([
            'project_id' => $project->id,
            'payment_date' => '2026-01-15',
        ]);

        $response = $this->getJson("/api/v1/projects/{$project->id}/payments?from=2026-01-01&to=2026-01-31");

        $response->assertOk();
        $response->assertJsonFragment(['id' => $recentPayment->id]);
        $response->assertJsonMissing(['id' => $oldPayment->id]);
    }

    public function test_filter_payments_by_amount_range()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = Project::factory()->create(['created_by' => $user->id]);

        $smallPayment = Payment::factory()->create([
            'project_id' => $project->id,
            'amount' => 500,
        ]);

        $largePayment = Payment::factory()->create([
            'project_id' => $project->id,
            'amount' => 5000,
        ]);

        $response = $this->getJson("/api/v1/projects/{$project->id}/payments?min_amount=1000&max_amount=10000");

        $response->assertOk();
        $response->assertJsonFragment(['id' => $largePayment->id]);
        $response->assertJsonMissing(['id' => $smallPayment->id]);
    }

    public function test_filter_payments_by_method()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = Project::factory()->create(['created_by' => $user->id]);

        $bankPayment = Payment::factory()->create([
            'project_id' => $project->id,
            'payment_method' => 'bank_transfer',
        ]);

        $cardPayment = Payment::factory()->create([
            'project_id' => $project->id,
            'payment_method' => 'credit_card',
        ]);

        $response = $this->getJson("/api/v1/projects/{$project->id}/payments?method=bank_transfer");

        $response->assertOk();
        $response->assertJsonFragment(['id' => $bankPayment->id]);
        $response->assertJsonMissing(['id' => $cardPayment->id]);
    }

    public function test_filter_payments_by_search()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = Project::factory()->create(['created_by' => $user->id]);

        $payment1 = Payment::factory()->create([
            'project_id' => $project->id,
            'reference_number' => 'INV-12345',
            'notes' => 'Regular payment',
        ]);

        $payment2 = Payment::factory()->create([
            'project_id' => $project->id,
            'reference_number' => 'INV-67890',
            'notes' => 'Final payment',
        ]);

        $response = $this->getJson("/api/v1/projects/{$project->id}/payments?search=12345");

        $response->assertOk();
        $response->assertJsonFragment(['id' => $payment1->id]);
        $response->assertJsonMissing(['id' => $payment2->id]);
    }

    public function test_get_completed_tasks_view()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $completedTask = \App\Domain\Task\Models\Task::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $todoTask = \App\Domain\Task\Models\Task::factory()->create([
            'user_id' => $user->id,
            'status' => 'todo',
        ]);

        $response = $this->getJson('/api/v1/tasks/views/completed');

        $response->assertOk();
        $response->assertJsonFragment(['id' => $completedTask->id]);
        $response->assertJsonMissing(['id' => $todoTask->id]);
    }
}
