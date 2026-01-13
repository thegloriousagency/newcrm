<?php

namespace App\Jobs;

use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeliverWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [60, 300, 900]; // 1 min, 5 min, 15 min

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Webhook $webhook,
        public string $event,
        public array $payload
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Skip if webhook is inactive
        if (!$this->webhook->active) {
            Log::info('Webhook delivery skipped (inactive)', [
                'webhook_id' => $this->webhook->id,
                'event' => $this->event,
            ]);
            return;
        }

        $timestamp = now()->timestamp;
        $signature = $this->generateSignature($timestamp);

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-Webhook-Event' => $this->event,
                    'X-Webhook-Timestamp' => $timestamp,
                    'X-Webhook-Signature' => $signature,
                    'User-Agent' => 'CRM-Webhook/1.0',
                ])
                ->post($this->webhook->url, $this->payload);

            $success = $response->successful();
            $responseBody = substr($response->body(), 0, 1000); // Truncate to 1000 chars

            // Log delivery
            WebhookDelivery::create([
                'webhook_id' => $this->webhook->id,
                'event' => $this->event,
                'payload' => $this->payload,
                'response_code' => $response->status(),
                'response_body' => $responseBody,
                'success' => $success,
                'attempted_at' => now(),
            ]);

            if ($success) {
                $this->webhook->resetFailedAttempts();
                $this->webhook->markTriggered();

                Log::info('Webhook delivered successfully', [
                    'webhook_id' => $this->webhook->id,
                    'event' => $this->event,
                    'status' => $response->status(),
                ]);
            } else {
                $this->webhook->incrementFailedAttempts();

                Log::warning('Webhook delivery failed', [
                    'webhook_id' => $this->webhook->id,
                    'event' => $this->event,
                    'status' => $response->status(),
                    'attempt' => $this->attempts(),
                ]);

                // Retry if not last attempt
                if ($this->attempts() < $this->tries) {
                    $this->release($this->backoff[$this->attempts() - 1] ?? 900);
                }
            }
        } catch (\Exception $e) {
            // Log delivery failure
            WebhookDelivery::create([
                'webhook_id' => $this->webhook->id,
                'event' => $this->event,
                'payload' => $this->payload,
                'response_code' => null,
                'response_body' => 'Exception: ' . substr($e->getMessage(), 0, 900),
                'success' => false,
                'attempted_at' => now(),
            ]);

            $this->webhook->incrementFailedAttempts();

            Log::error('Webhook delivery exception', [
                'webhook_id' => $this->webhook->id,
                'event' => $this->event,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts(),
            ]);

            // Retry if not last attempt
            if ($this->attempts() < $this->tries) {
                $this->release($this->backoff[$this->attempts() - 1] ?? 900);
            } else {
                // Final failure - job will be marked as failed
                throw $e;
            }
        }
    }

    /**
     * Generate HMAC-SHA256 signature for the webhook payload.
     */
    private function generateSignature(int $timestamp): string
    {
        $payload = json_encode($this->payload);
        $signaturePayload = $timestamp . '.' . $payload;

        return hash_hmac('sha256', $signaturePayload, $this->webhook->secret);
    }
}
