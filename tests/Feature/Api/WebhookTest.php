<?php

namespace Tests\Feature\Api;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Payment;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\ClientStatus;
use App\Domain\Shared\Enums\ClientType;
use App\Domain\Shared\Enums\ProjectStatus;
use App\Events\ClientCreated;
use App\Events\PaymentReceived;
use App\Jobs\DeliverWebhookJob;
use App\Models\User;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    // ============================================
    // WEBHOOK CRUD TESTS
    // ============================================

    public function test_user_can_create_webhook()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/webhooks', [
                'url' => 'https://example.com/webhook',
                'events' => ['client.created', 'payment.received'],
            ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => [
                'id',
                'url',
                'events',
                'secret', // Secret only returned on creation
                'active',
                'failed_attempts',
                'created_at',
            ],
        ]);

        $this->assertDatabaseHas('webhooks', [
            'user_id' => $user->id,
            'url' => 'https://example.com/webhook',
            'active' => true,
        ]);

        // Verify secret is 64 characters
        $this->assertEquals(64, strlen($response->json('data.secret')));
    }

    public function test_webhook_url_must_be_https()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/webhooks', [
                'url' => 'http://example.com/webhook', // HTTP not allowed
                'events' => ['client.created'],
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['url']);
        $this->assertStringContainsString('HTTPS', $response->json('errors.url.0'));
    }

    public function test_webhook_requires_at_least_one_event()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/webhooks', [
                'url' => 'https://example.com/webhook',
                'events' => [], // Empty array
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['events']);
    }

    public function test_webhook_events_must_be_valid()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/webhooks', [
                'url' => 'https://example.com/webhook',
                'events' => ['invalid.event'], // Not in allowed list
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['events.0']);
    }

    public function test_user_can_list_their_webhooks()
    {
        $user = User::factory()->create();

        // Create 3 webhooks for user
        Webhook::factory()->count(3)->create(['user_id' => $user->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/webhooks');

        $response->assertOk();
        $this->assertCount(3, $response->json('data'));

        // Verify secret is not included in list
        $this->assertArrayNotHasKey('secret', $response->json('data.0'));
    }

    public function test_user_only_sees_their_own_webhooks()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        Webhook::factory()->count(2)->create(['user_id' => $userA->id]);
        Webhook::factory()->count(3)->create(['user_id' => $userB->id]);

        $response = $this->actingAs($userA, 'sanctum')
            ->getJson('/api/v1/webhooks');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_user_can_update_webhook()
    {
        $user = User::factory()->create();
        $webhook = Webhook::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson("/api/v1/webhooks/{$webhook->id}", [
                'url' => 'https://new-url.com/webhook',
                'events' => ['payment.received'],
                'active' => false,
            ]);

        $response->assertOk();
        $this->assertDatabaseHas('webhooks', [
            'id' => $webhook->id,
            'url' => 'https://new-url.com/webhook',
            'active' => false,
        ]);
    }

    public function test_user_cannot_update_another_users_webhook()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $webhookB = Webhook::factory()->create(['user_id' => $userB->id]);

        $response = $this->actingAs($userA, 'sanctum')
            ->putJson("/api/v1/webhooks/{$webhookB->id}", [
                'url' => 'https://hacker.com/steal',
            ]);

        $response->assertStatus(404);
    }

    public function test_user_can_delete_webhook()
    {
        $user = User::factory()->create();
        $webhook = Webhook::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/webhooks/{$webhook->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('webhooks', ['id' => $webhook->id]);
    }

    // ============================================
    // WEBHOOK DELIVERY TESTS
    // ============================================

    public function test_webhook_delivers_on_client_created_event()
    {
        Queue::fake();

        $user = User::factory()->create();
        $webhook = Webhook::factory()->create([
            'user_id' => $user->id,
            'events' => ['client.created'],
        ]);

        $client = Client::factory()->create([
            'created_by' => $user->id,
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
        ]);

        // Dispatch event
        event(new ClientCreated($client));

        // Assert job was queued
        Queue::assertPushed(DeliverWebhookJob::class, function ($job) use ($webhook) {
            return $job->webhook->id === $webhook->id
                && $job->event === 'client.created';
        });
    }

    public function test_webhook_not_delivered_for_unsubscribed_event()
    {
        Queue::fake();

        $user = User::factory()->create();
        $webhook = Webhook::factory()->create([
            'user_id' => $user->id,
            'events' => ['payment.received'], // Only subscribed to payments
        ]);

        $client = Client::factory()->create([
            'created_by' => $user->id,
            'type' => ClientType::COMPANY,
            'status' => ClientStatus::ACTIVE,
        ]);

        // Dispatch client event
        event(new ClientCreated($client));

        // Assert job was NOT queued
        Queue::assertNotPushed(DeliverWebhookJob::class);
    }

    public function test_webhook_delivery_includes_signature()
    {
        Http::fake(['https://example.com/webhook' => Http::response('OK', 200)]);

        $user = User::factory()->create();
        $webhook = Webhook::factory()->create([
            'user_id' => $user->id,
            'url' => 'https://example.com/webhook',
            'secret' => 'test-secret-key',
        ]);

        $payload = [
            'event' => 'test.event',
            'data' => ['foo' => 'bar'],
        ];

        $job = new DeliverWebhookJob($webhook, 'test.event', $payload);
        $job->handle();

        // Assert HTTP request was made with signature
        Http::assertSent(function ($request) {
            return $request->hasHeader('X-Webhook-Event')
                && $request->hasHeader('X-Webhook-Timestamp')
                && $request->hasHeader('X-Webhook-Signature');
        });
    }

    public function test_webhook_delivery_logged()
    {
        Http::fake(['https://example.com/webhook' => Http::response('OK', 200)]);

        $user = User::factory()->create();
        $webhook = Webhook::factory()->create([
            'user_id' => $user->id,
            'url' => 'https://example.com/webhook',
        ]);

        $payload = ['event' => 'test.event'];

        $job = new DeliverWebhookJob($webhook, 'test.event', $payload);
        $job->handle();

        // Assert delivery was logged
        $this->assertDatabaseHas('webhook_deliveries', [
            'webhook_id' => $webhook->id,
            'event' => 'test.event',
            'response_code' => 200,
            'success' => true,
        ]);
    }

    public function test_failed_delivery_increments_failure_count()
    {
        Http::fake(['https://example.com/webhook' => Http::response('Error', 500)]);

        $user = User::factory()->create();
        $webhook = Webhook::factory()->create([
            'user_id' => $user->id,
            'url' => 'https://example.com/webhook',
            'failed_attempts' => 0,
        ]);

        $job = new DeliverWebhookJob($webhook, 'test.event', ['data' => 'test']);
        $job->handle();

        $webhook->refresh();
        $this->assertEquals(1, $webhook->failed_attempts);
    }

    public function test_webhook_deactivated_after_10_failures()
    {
        Http::fake(['https://example.com/webhook' => Http::response('Error', 500)]);

        $user = User::factory()->create();
        $webhook = Webhook::factory()->create([
            'user_id' => $user->id,
            'url' => 'https://example.com/webhook',
            'failed_attempts' => 9, // One more will hit 10
            'active' => true,
        ]);

        $job = new DeliverWebhookJob($webhook, 'test.event', ['data' => 'test']);
        $job->handle();

        $webhook->refresh();
        $this->assertEquals(10, $webhook->failed_attempts);
        $this->assertFalse($webhook->active);
    }

    public function test_user_can_view_webhook_deliveries()
    {
        $user = User::factory()->create();
        $webhook = Webhook::factory()->create(['user_id' => $user->id]);

        // Create some deliveries
        WebhookDelivery::factory()->count(5)->create([
            'webhook_id' => $webhook->id,
            'success' => true,
        ]);
        WebhookDelivery::factory()->count(2)->create([
            'webhook_id' => $webhook->id,
            'success' => false,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/webhooks/{$webhook->id}/deliveries");

        $response->assertOk();
        $this->assertCount(7, $response->json('data'));
    }

    public function test_can_filter_deliveries_by_success()
    {
        $user = User::factory()->create();
        $webhook = Webhook::factory()->create(['user_id' => $user->id]);

        WebhookDelivery::factory()->count(5)->create([
            'webhook_id' => $webhook->id,
            'success' => true,
        ]);
        WebhookDelivery::factory()->count(2)->create([
            'webhook_id' => $webhook->id,
            'success' => false,
        ]);

        // Filter for successful only
        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/v1/webhooks/{$webhook->id}/deliveries?success=true");

        $response->assertOk();
        $this->assertCount(5, $response->json('data'));
    }
}
