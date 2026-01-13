<?php

namespace App\Http\Requests\Client;

use App\Domain\Client\Enums\ClientStatus;
use App\Domain\Client\Enums\ClientType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class ImportClientsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'clients' => ['required', 'array', 'min:1', 'max:500'],
            'clients.*.name' => ['required', 'string', 'max:255'],
            'clients.*.email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'clients.*.type' => ['sometimes', new Enum(ClientType::class)],
            'clients.*.status' => ['sometimes', new Enum(ClientStatus::class)],
            'clients.*.phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'clients.*.website' => ['sometimes', 'nullable', 'url', 'max:255'],
            'clients.*.address' => ['sometimes', 'nullable', 'string'],
            'clients.*.city' => ['sometimes', 'nullable', 'string', 'max:255'],
            'clients.*.state' => ['sometimes', 'nullable', 'string', 'max:255'],
            'clients.*.postal_code' => ['sometimes', 'nullable', 'string', 'max:20'],
            'clients.*.country' => ['sometimes', 'nullable', 'string', 'max:255'],
            'clients.*.notes' => ['sometimes', 'nullable', 'string'],
            'clients.*.metadata' => ['sometimes', 'nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'clients.max' => 'Bulk import is limited to 500 clients at a time.',
            'clients.*.name.required' => 'Each client must have a name.',
            'clients.*.email.email' => 'One or more email addresses are invalid.',
        ];
    }
}
