<?php

namespace Tests\Feature\Api;

use App\Domain\Shared\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tag_name_is_required_on_create()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tags', [
                'type' => 'project',
                'color' => '#FF0000',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
        $response->assertJsonStructure([
            'message',
            'errors' => ['name'],
            'code',
            'status',
        ]);
        $this->assertEquals('VALIDATION_FAILED', $response->json('code'));
        $this->assertEquals(422, $response->json('status'));
    }

    public function test_tag_name_must_be_string()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tags', [
                'name' => 12345,
                'type' => 'project',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    public function test_tag_name_must_be_unique()
    {
        $user = User::factory()->create();

        Tag::create([
            'name' => 'Existing Tag',
            'type' => 'project',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tags', [
                'name' => 'Existing Tag',
                'type' => 'client',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    public function test_tag_name_has_max_length_255()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tags', [
                'name' => str_repeat('a', 256),
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    public function test_tag_type_is_optional()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tags', [
                'name' => 'Valid Tag',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('tags', [
            'name' => 'Valid Tag',
            'type' => null,
        ]);
    }

    public function test_tag_type_has_max_length_255()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tags', [
                'name' => 'Test Tag',
                'type' => str_repeat('a', 256),
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['type']);
    }

    public function test_tag_color_is_optional()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tags', [
                'name' => 'Colorless Tag',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('tags', [
            'name' => 'Colorless Tag',
            'color' => null,
        ]);
    }

    public function test_tag_color_has_max_length_20()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tags', [
                'name' => 'Test Tag',
                'color' => str_repeat('a', 21),
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['color']);
    }

    public function test_tag_update_requires_name()
    {
        $user = User::factory()->create();
        $tag = Tag::create([
            'name' => 'Original Tag',
            'type' => 'project',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/v1/tags/{$tag->id}", [
                'type' => 'client',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    public function test_tag_update_allows_same_name()
    {
        $user = User::factory()->create();
        $tag = Tag::create([
            'name' => 'My Tag',
            'type' => 'project',
        ]);

        // Update with same name should work (unique rule ignores self)
        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/v1/tags/{$tag->id}", [
                'name' => 'My Tag',
                'type' => 'client',
            ]);

        $response->assertOk();
        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => 'My Tag',
            'type' => 'client',
        ]);
    }

    public function test_tag_update_rejects_existing_name()
    {
        $user = User::factory()->create();
        $tag1 = Tag::create(['name' => 'Tag One']);
        $tag2 = Tag::create(['name' => 'Tag Two']);

        // Try to update tag2 to have tag1's name
        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/v1/tags/{$tag2->id}", [
                'name' => 'Tag One',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    public function test_successful_tag_creation_with_all_fields()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/tags', [
                'name' => 'Complete Tag',
                'type' => 'project',
                'color' => '#FF5733',
            ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'type',
                'color',
            ],
        ]);
        $this->assertEquals('Complete Tag', $response->json('data.name'));
        $this->assertEquals('project', $response->json('data.type'));
        $this->assertEquals('#FF5733', $response->json('data.color'));
    }

    public function test_successful_tag_update()
    {
        $user = User::factory()->create();
        $tag = Tag::create([
            'name' => 'Original',
            'type' => 'project',
            'color' => '#000000',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/v1/tags/{$tag->id}", [
                'name' => 'Updated',
                'type' => 'client',
                'color' => '#FFFFFF',
            ]);

        $response->assertOk();
        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => 'Updated',
            'type' => 'client',
            'color' => '#FFFFFF',
        ]);
    }
}
