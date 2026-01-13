<?php

namespace App\Http\Requests\Task;

use App\Domain\Shared\Enums\TaskPriority;
use App\Domain\Shared\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class BulkUpdateTasksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorization happens per-item in controller
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id' => ['required', 'integer', 'exists:tasks,id'],
            'items.*.status' => ['sometimes', new Enum(TaskStatus::class)],
            'items.*.priority' => ['sometimes', new Enum(TaskPriority::class)],
            'items.*.due_date' => ['sometimes', 'nullable', 'date'],
            'items.*.project_id' => ['sometimes', 'nullable', 'integer', 'exists:projects,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.max' => 'Bulk updates are limited to 100 items at a time.',
            'items.*.id.exists' => 'One or more task IDs do not exist.',
            'items.*.project_id.exists' => 'One or more project IDs do not exist.',
        ];
    }
}
