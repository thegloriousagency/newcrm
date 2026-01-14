<?php

namespace App\Services;

use Illuminate\Support\Str;

class ToastService
{
    private const SESSION_KEY = 'toasts';
    private const EVENT_NAME = 'toast:show';

    /**
     * Show a success toast notification.
     */
    public function success(string $message, ?string $title = null, ?int $timeout = null): self
    {
        return $this->add('success', $message, $title, $timeout);
    }

    /**
     * Show an error toast notification.
     */
    public function error(string $message, ?string $title = null, ?int $timeout = null): self
    {
        return $this->add('error', $message, $title, $timeout);
    }

    /**
     * Show a warning toast notification.
     */
    public function warning(string $message, ?string $title = null, ?int $timeout = null): self
    {
        return $this->add('warning', $message, $title, $timeout);
    }

    /**
     * Show an info toast notification.
     */
    public function info(string $message, ?string $title = null, ?int $timeout = null): self
    {
        return $this->add('info', $message, $title, $timeout);
    }

    /**
     * Add a toast notification to the queue.
     */
    private function add(string $type, string $message, ?string $title, ?int $timeout): self
    {
        $payload = $this->buildPayload($type, $message, $title, $timeout);

        // Always add to session flash for full page loads and redirects
        $this->flashToSession($payload);

        // If in Livewire request context, also dispatch browser event
        if ($this->isLivewireRequest()) {
            $this->dispatchLivewireEvent($payload);
        }

        return $this;
    }

    /**
     * Build the toast payload.
     */
    private function buildPayload(string $type, string $message, ?string $title, ?int $timeout): array
    {
        $payload = [
            'id' => Str::uuid()->toString(),
            'type' => $type,
            'message' => $message,
            'timeout' => $timeout ?? config('toast.default_timeout', 5000),
        ];

        if ($title) {
            $payload['title'] = $title;
        }

        return $payload;
    }

    /**
     * Check if the current request is a Livewire request.
     */
    private function isLivewireRequest(): bool
    {
        return request()->hasHeader('X-Livewire');
    }

    /**
     * Dispatch toast event for Livewire to catch on frontend.
     */
    private function dispatchLivewireEvent(array $payload): void
    {
        // For Livewire 3, inject JavaScript that will execute after the response
        $script = sprintf(
            "window.dispatchEvent(new CustomEvent('%s', { detail: %s }));",
            self::EVENT_NAME,
            json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)
        );

        // Use Livewire's script injection mechanism
        if (app()->bound('livewire')) {
            try {
                $component = \Livewire\Livewire::current();
                if ($component) {
                    $component->js($script);
                }
            } catch (\Exception $e) {
                // If we can't access the current component, fall back to session
                // The toast will appear on next page load
                \Log::debug('Toast: Could not dispatch Livewire event, will use session flash', [
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Flash toast to session for next request.
     */
    private function flashToSession(array $payload): void
    {
        $toasts = session()->get(self::SESSION_KEY, []);
        $toasts[] = $payload;
        session()->flash(self::SESSION_KEY, $toasts);
    }

    /**
     * Get all toasts from session and remove them.
     */
    public function getToasts(): array
    {
        return session()->pull(self::SESSION_KEY, []);
    }

    /**
     * Get the event name used for broadcasting toasts.
     */
    public static function getEventName(): string
    {
        return self::EVENT_NAME;
    }
}
