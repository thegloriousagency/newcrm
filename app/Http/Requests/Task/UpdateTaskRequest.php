<?php

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Enum;
use App\Domain\Shared\Enums\TaskPriority;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Project\Models\Project;

class UpdateTaskRequest extends FormRequest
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
        $userId = $this->user()?->id;

        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'required', new Enum(TaskStatus::class)],
            'priority' => ['sometimes', 'required', new Enum(TaskPriority::class)],
            'project_id' => ['sometimes', 'nullable', $this->projectRule($userId)],
            'due_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:today'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'tags' => ['sometimes', 'nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $startDate = $this->input('start_date');
            $dueDate = $this->input('due_date');

            if ($startDate && $dueDate && $startDate > $dueDate) {
                $validator->errors()->add('start_date', 'The start date must be before or equal to the due date.');
            }
        });
    }

    protected function projectRule(?int $userId): Exists
    {
        $user = $this->user();

        if (! $user) {
            return Rule::exists('projects', 'id')->whereRaw('1 = 0');
        }

        return Rule::exists('projects', 'id')->whereIn(
            'id',
            Project::accessibleTo($user)->select('projects.id')
        );
    }
}
