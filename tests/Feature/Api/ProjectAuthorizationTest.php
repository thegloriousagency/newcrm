<?php

namespace Tests\Feature\Api;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ClientType;
use App\Domain\Shared\Enums\ProjectPriority;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_only_see_their_accessible_projects_in_index()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientA = Client::factory()->create(['created_by' => $userA->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);
        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $projectA = Project::factory()->create([
            'name' => 'Project A',
            'client_id' => $clientA->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $userA->id,
            'project_manager_id' => $userA->id,
        ]);

        $projectB = Project::factory()->create([
            'name' => 'Project B',
            'client_id' => $clientB->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $userB->id,
            'project_manager_id' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson('/api/v1/projects');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.name', 'Project A');
    }

    public function test_user_cannot_view_other_users_project()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $projectB = Project::factory()->create([
            'name' => 'Project B',
            'client_id' => $clientB->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $userB->id,
            'project_manager_id' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson("/api/v1/projects/{$projectB->id}");

        $response->assertForbidden();
    }

    public function test_user_cannot_update_other_users_project()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $projectB = Project::factory()->create([
            'name' => 'Project B',
            'client_id' => $clientB->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $userB->id,
            'project_manager_id' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->putJson("/api/v1/projects/{$projectB->id}", [
                'name' => 'Updated Project',
                'client_id' => $clientB->id,
                'status' => ProjectStatus::IN_PROGRESS->value,
                'priority' => ProjectPriority::HIGH->value,
            ]);

        $response->assertForbidden();
    }

    public function test_user_cannot_delete_other_users_project()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $clientB = Client::factory()->create(['created_by' => $userB->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $projectB = Project::factory()->create([
            'name' => 'Project B',
            'client_id' => $clientB->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $userB->id,
            'project_manager_id' => $userB->id,
        ]);

        $response = $this->actingAs($userA, 'sanctum')
            ->deleteJson("/api/v1/projects/{$projectB->id}");

        $response->assertForbidden();
    }

    public function test_user_can_view_their_own_project()
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['created_by' => $user->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $project = Project::factory()->create([
            'name' => 'My Project',
            'client_id' => $client->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $user->id,
            'project_manager_id' => $user->id,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}");

        $response->assertOk();
        $response->assertJsonPath('data.name', 'My Project');
    }

    public function test_team_member_can_access_project()
    {
        $manager = User::factory()->create();
        $teamMember = User::factory()->create();
        $client = Client::factory()->create(['created_by' => $manager->id, 'type' => ClientType::COMPANY, 'status' => ClientStatus::ACTIVE]);

        $project = Project::factory()->create([
            'name' => 'Team Project',
            'client_id' => $client->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'priority' => ProjectPriority::HIGH,
            'created_by' => $manager->id,
            'project_manager_id' => $manager->id,
        ]);

        // Add team member
        $project->team()->attach($teamMember->id, ['role' => 'member']);

        $response = $this->actingAs($teamMember, 'sanctum')
            ->getJson("/api/v1/projects/{$project->id}");

        $response->assertOk();
        $response->assertJsonPath('data.name', 'Team Project');
    }
}
