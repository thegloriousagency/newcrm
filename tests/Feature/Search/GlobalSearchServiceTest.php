<?php

namespace Tests\Feature\Search;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Task\Models\Task;
use App\Services\GlobalSearchService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['scout.driver' => 'collection']);
    }

    public function test_task_results_are_scoped_to_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $userTask = Task::factory()->create(['user_id' => $user->id, 'title' => 'Shared Task']);
        $otherTask = Task::factory()->create(['user_id' => $otherUser->id, 'title' => 'Shared Task']);

        $results = app(GlobalSearchService::class)->search('Shared', $user, 10);
        $taskIds = collect($results['tasks'])->pluck('id');

        $this->assertTrue($taskIds->contains($userTask->id));
        $this->assertFalse($taskIds->contains($otherTask->id));
    }

    public function test_project_results_respect_access_rules(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $userProject = Project::factory()->create([
            'name' => 'Searchable Project A',
            'project_manager_id' => $user->id,
        ]);
        $otherProject = Project::factory()->create([
            'name' => 'Searchable Project B',
            'project_manager_id' => $otherUser->id,
        ]);

        $results = app(GlobalSearchService::class)->search('Searchable', $user, 10);
        $projectIds = collect($results['projects'])->pluck('id');

        $this->assertTrue($projectIds->contains($userProject->id));
        $this->assertFalse($projectIds->contains($otherProject->id));
    }

    public function test_client_results_respect_project_access(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $userClient = Client::factory()->create(['name' => 'Access Client A']);
        Project::factory()->create([
            'client_id' => $userClient->id,
            'project_manager_id' => $user->id,
            'name' => 'Client Project A',
        ]);

        $otherClient = Client::factory()->create(['name' => 'Access Client B']);
        Project::factory()->create([
            'client_id' => $otherClient->id,
            'project_manager_id' => $otherUser->id,
            'name' => 'Client Project B',
        ]);

        $results = app(GlobalSearchService::class)->search('Access Client', $user, 10);
        $clientIds = collect($results['clients'])->pluck('id');

        $this->assertTrue($clientIds->contains($userClient->id));
        $this->assertFalse($clientIds->contains($otherClient->id));
    }
}
