<?php

namespace App\Http\Requests\Project;

use App\Domain\Shared\Enums\ProjectStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class BulkStatusUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorization happens per-item in controller
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id' => ['required', 'integer', 'exists:projects,id'],
            'items.*.status' => ['required', new Enum(ProjectStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'items.max' => 'Bulk status updates are limited to 100 projects at a time.',
            'items.*.id.exists' => 'One or more project IDs do not exist.',
        ];
    }
}
