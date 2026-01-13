<?php

namespace Tests\Feature\Tasks;

use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_accessible_projects_scope_includes_manager_creator_and_team(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $managed = Project::factory()->create([
            'project_manager_id' => $user->id,
        ]);

        $created = Project::factory()->create([
            'created_by' => $user->id,
        ]);

        $teamProject = Project::factory()->create();
        $teamProject->team()->attach($user->id, ['role' => 'member']);

        Project::factory()->create([
            'project_manager_id' => $otherUser->id,
        ]);

        $projects = Project::accessibleTo($user)->get();

        $this->assertTrue($projects->contains($managed));
        $this->assertTrue($projects->contains($created));
        $this->assertTrue($projects->contains($teamProject));
        $this->assertCount(3, $projects);
    }
}
