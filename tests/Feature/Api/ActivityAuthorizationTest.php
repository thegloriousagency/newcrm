<?php

namespace Tests\Feature\Api;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ClientType;
use App\Domain\Shared\Enums\ProjectPriority;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Domain\Shared\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_only_see_activities_for_accessible_subjects()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientA = Client::factory()->create(['created_by' => $userA->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);
        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $activityA = Activity::create([
            'type' => 'created',
            'subject_type' => Client::class,
            'subject_id' => $clientA->id,
            'causer_id' => $userA->id,
            'description' => 'Client created',
        ]);

        $activityB = Activity::create([
            'type' => 'created',
            'subject_type' => Client::class,
            'subject_id' => $clientB->id,
            'causer_id' => $userB->id,
            'description' => 'Client created',
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson('/api/v1/activities');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals($activityA->id, $response->json('data.0.id'));
    }

    public function test_user_cannot_view_activity_for_inaccessible_subject()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $activityB = Activity::create([
            'type' => 'created',
            'subject_type' => Client::class,
            'subject_id' => $clientB->id,
            'causer_id' => $userB->id,
            'description' => 'Client created',
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson("/api/v1/activities/{$activityB->id}");

        $response->assertForbidden();
    }

    public function test_user_can_view_activity_for_accessible_project()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['created_by' => $user->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $project = Project::factory()->create([
            'client_id' => $client->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $user->id,
            'project_manager_id' => $user->id,
        ]);

        $activity = Activity::create([
            'type' => 'created',
            'subject_type' => Project::class,
            'subject_id' => $project->id,
            'causer_id' => $user->id,
            'description' => 'Project created',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/activities/{$activity->id}");

        $response->assertOk();
        $this->assertEquals($activity->id, $response->json('data.id'));
    }

    public function test_activities_filtered_by_subject_type_respects_authorization()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientA = Client::factory()->create(['created_by' => $userA->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);
        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $projectA = Project::factory()->create([
            'client_id' => $clientA->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $userA->id,
            'project_manager_id' => $userA->id,
        ]);

        $projectB = Project::factory()->create([
            'client_id' => $clientB->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $userB->id,
            'project_manager_id' => $userB->id,
        ]);

        Activity::create([
            'type' => 'created',
            'subject_type' => Project::class,
            'subject_id' => $projectA->id,
            'causer_id' => $userA->id,
            'description' => 'Project A created',
        ]);

        Activity::create([
            'type' => 'created',
            'subject_type' => Project::class,
            'subject_id' => $projectB->id,
            'causer_id' => $userB->id,
            'description' => 'Project B created',
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson('/api/v1/activities?subject_type=' . urlencode(Project::class));

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }
}
