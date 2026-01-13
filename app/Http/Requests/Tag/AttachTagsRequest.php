<?php

namespace App\Http\Requests\Tag;

use Illuminate\Foundation\Http\FormRequest;

class AttachTagsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tags' => ['required', 'array', 'min:1'],
            'tags.*' => ['required', 'string', 'exists:tags,name'],
        ];
    }

    public function messages(): array
    {
        return [
            'tags.required' => 'At least one tag must be provided.',
            'tags.*.exists' => 'One or more tag names do not exist.',
        ];
    }
}
