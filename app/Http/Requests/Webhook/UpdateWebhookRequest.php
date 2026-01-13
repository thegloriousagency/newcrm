<?php

namespace App\Http\Requests\Webhook;

use App\Models\Webhook;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'url' => ['sometimes', 'required', 'url', 'starts_with:https://'],
            'events' => ['sometimes', 'required', 'array', 'min:1'],
            'events.*' => ['required', 'string', Rule::in(Webhook::AVAILABLE_EVENTS)],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'url.starts_with' => 'The webhook URL must use HTTPS for security.',
            'events.min' => 'You must specify at least one event to subscribe to.',
            'events.*.in' => 'Invalid event name. See available events in documentation.',
        ];
    }
}
