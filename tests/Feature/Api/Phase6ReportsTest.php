<?php

namespace Tests\Feature\Api;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Payment;
use App\Domain\Project\Models\Project;
use App\Domain\Task\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase6ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_report_returns_aggregated_data()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $client = Client::factory()->create(['created_by' => $user->id]);
        $project = Project::factory()->create(['client_id' => $client->id, 'created_by' => $user->id]);
        Payment::factory()->count(2)->create(['project_id' => $project->id, 'amount' => 500]);
        Task::factory()->count(5)->create(['user_id' => $user->id]);
        Task::factory()->count(3)->create(['user_id' => $user->id, 'status' => 'completed']);

        $response = $this->getJson('/api/v1/reports/summary');

        $response->assertOk();
        $response->assertJsonStructure([
            'summary' => [
                'total_revenue',
                'payment_count',
                'project_count',
                'client_count',
                'task_count',
                'completed_task_count',
            ],
            'filters',
        ]);

        $response->assertJson([
            'summary' => [
                'total_revenue' => 1000.0,
                'payment_count' => 2,
                'project_count' => 1,
                'client_count' => 1,
                'task_count' => 8,
                'completed_task_count' => 3,
            ],
        ]);
    }

    public function test_summary_report_filters_by_date_range()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = Project::factory()->create(['created_by' => $user->id]);

        Payment::factory()->create([
            'project_id' => $project->id,
            'amount' => 500,
            'payment_date' => '2025-12-15',
        ]);

        Payment::factory()->create([
            'project_id' => $project->id,
            'amount' => 1000,
            'payment_date' => '2026-01-15',
        ]);

        $response = $this->getJson('/api/v1/reports/summary?from=2026-01-01&to=2026-01-31');

        $response->assertOk();
        $response->assertJson([
            'summary' => [
                'total_revenue' => 1000.0,
                'payment_count' => 1,
            ],
        ]);
    }

    public function test_financials_by_client_report()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $client1 = Client::factory()->create(['created_by' => $user->id]);
        $client2 = Client::factory()->create(['created_by' => $user->id]);

        $project1 = Project::factory()->create([
            'client_id' => $client1->id,
            'created_by' => $user->id,
            'budget' => 10000,
        ]);
        Payment::factory()->create(['project_id' => $project1->id, 'amount' => 6000]);

        $project2 = Project::factory()->create([
            'client_id' => $client2->id,
            'created_by' => $user->id,
            'budget' => 5000,
        ]);
        Payment::factory()->create(['project_id' => $project2->id, 'amount' => 5000]);

        $response = $this->getJson('/api/v1/reports/financials/by-client');

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'client_id',
                    'client_name',
                    'projects_count',
                    'total_budget',
                    'total_paid',
                    'outstanding_balance',
                    'payment_progress',
                ],
            ],
            'links',
            'meta',
        ]);

        // Client 1 should have outstanding balance
        $response->assertJsonFragment([
            'client_id' => $client1->id,
            'total_budget' => 10000.0,
            'total_paid' => 6000.0,
            'outstanding_balance' => 4000.0,
            'payment_progress' => 60.0,
        ]);

        // Client 2 should be fully paid
        $response->assertJsonFragment([
            'client_id' => $client2->id,
            'total_budget' => 5000.0,
            'total_paid' => 5000.0,
            'outstanding_balance' => 0.0,
            'payment_progress' => 100.0,
        ]);
    }

    public function test_financials_by_client_filters_by_date_range()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $client = Client::factory()->create(['created_by' => $user->id]);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'created_by' => $user->id,
            'budget' => 10000,
        ]);

        Payment::factory()->create([
            'project_id' => $project->id,
            'amount' => 3000,
            'payment_date' => '2025-12-15',
        ]);

        Payment::factory()->create([
            'project_id' => $project->id,
            'amount' => 4000,
            'payment_date' => '2026-01-15',
        ]);

        $response = $this->getJson('/api/v1/reports/financials/by-client?from=2026-01-01&to=2026-01-31');

        $response->assertOk();
        $response->assertJsonFragment([
            'client_id' => $client->id,
            'total_paid' => 4000.0,
        ]);
    }

    public function test_task_completion_rate_report()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Task::factory()->count(10)->create(['user_id' => $user->id, 'status' => 'todo']);
        Task::factory()->count(5)->create(['user_id' => $user->id, 'status' => 'completed']);
        Task::factory()->count(2)->create(['user_id' => $user->id, 'status' => 'in_progress']);

        // Create overdue tasks
        Task::factory()->count(3)->create([
            'user_id' => $user->id,
            'status' => 'todo',
            'due_date' => now()->subDays(5),
        ]);

        $response = $this->getJson('/api/v1/reports/tasks/completion-rate');

        $response->assertOk();
        $response->assertJsonStructure([
            'summary' => [
                'total_tasks',
                'completed_tasks',
                'overdue_tasks',
                'completion_rate',
            ],
            'by_status',
            'by_priority',
            'filters',
        ]);

        $data = $response->json();

        $this->assertEquals(20, $data['summary']['total_tasks']); // 10 + 5 + 2 + 3
        $this->assertEquals(5, $data['summary']['completed_tasks']);
        $this->assertEquals(3, $data['summary']['overdue_tasks']);
        $this->assertEquals(25.0, $data['summary']['completion_rate']); // 5/20 * 100
    }

    public function test_task_completion_rate_filters_by_date_range()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Task::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed',
            'created_at' => '2025-12-15',
        ]);

        Task::factory()->count(2)->create([
            'user_id' => $user->id,
            'status' => 'completed',
            'created_at' => '2026-01-15',
        ]);

        Task::factory()->count(3)->create([
            'user_id' => $user->id,
            'status' => 'todo',
            'created_at' => '2026-01-15',
        ]);

        $response = $this->getJson('/api/v1/reports/tasks/completion-rate?from=2026-01-01&to=2026-01-31');

        $response->assertOk();
        $response->assertJson([
            'summary' => [
                'total_tasks' => 5,
                'completed_tasks' => 2,
                'completion_rate' => 40.0,
            ],
        ]);
    }

    public function test_reports_scope_to_user_data()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        Sanctum::actingAs($user1);

        // Create data for user1
        $client1 = Client::factory()->create(['created_by' => $user1->id]);
        $project1 = Project::factory()->create(['client_id' => $client1->id, 'created_by' => $user1->id]);
        Payment::factory()->create(['project_id' => $project1->id, 'amount' => 1000]);

        // Create data for user2
        $client2 = Client::factory()->create(['created_by' => $user2->id]);
        $project2 = Project::factory()->create(['client_id' => $client2->id, 'created_by' => $user2->id]);
        Payment::factory()->create(['project_id' => $project2->id, 'amount' => 5000]);

        $response = $this->getJson('/api/v1/reports/summary');

        $response->assertOk();
        $response->assertJson([
            'summary' => [
                'total_revenue' => 1000.0,
                'client_count' => 1,
            ],
        ]);

        // Should not include user2's data
        $this->assertNotEquals(6000.0, $response->json('summary.total_revenue'));
    }
}
