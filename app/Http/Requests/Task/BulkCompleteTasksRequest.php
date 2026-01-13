<?php

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;

class BulkCompleteTasksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorization happens per-item in controller
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'exists:tasks,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'ids.max' => 'Bulk complete is limited to 100 tasks at a time.',
            'ids.*.exists' => 'One or more task IDs do not exist.',
        ];
    }
}
