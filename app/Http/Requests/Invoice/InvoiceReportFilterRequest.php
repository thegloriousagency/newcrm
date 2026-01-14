<?php

namespace App\Http\Requests\Invoice;

use Illuminate\Foundation\Http\FormRequest;

class InvoiceReportFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'billing_profile_id' => ['nullable', 'integer', 'exists:billing_profiles,id'],
            'currency' => ['nullable', 'string', 'size:3'],
            'issue_date_from' => ['nullable', 'date'],
            'issue_date_to' => ['nullable', 'date', 'after_or_equal:issue_date_from'],
            'due_date_from' => ['nullable', 'date'],
            'due_date_to' => ['nullable', 'date', 'after_or_equal:due_date_from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'project_id.exists' => 'The selected project does not exist.',
            'client_id.exists' => 'The selected client does not exist.',
            'billing_profile_id.exists' => 'The selected billing profile does not exist.',
            'currency.size' => 'Currency must be a 3-letter code (e.g., USD, CAD, EUR).',
            'issue_date_to.after_or_equal' => 'Issue date to must be on or after issue date from.',
            'due_date_to.after_or_equal' => 'Due date to must be on or after due date from.',
        ];
    }
}
