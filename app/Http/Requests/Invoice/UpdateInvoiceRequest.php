<?php

namespace App\Http\Requests\Invoice;

use App\Domain\Shared\Enums\Currency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateInvoiceRequest extends FormRequest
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
            'billing_profile_id' => ['sometimes', 'required', 'exists:billing_profiles,id'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'currency' => ['sometimes', 'required', new Enum(Currency::class)],
            'issue_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'client_message' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
