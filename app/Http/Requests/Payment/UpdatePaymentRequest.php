<?php

namespace App\Http\Requests\Payment;

use App\Domain\Project\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentRequest extends FormRequest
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
            'amount' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'payment_date' => ['sometimes', 'required', 'date', 'before_or_equal:today'],
            'payment_method' => ['sometimes', 'nullable', Rule::in(Payment::METHODS)],
            'reference_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'notes' => ['sometimes', 'nullable', 'string'],
            'received_by' => ['sometimes', 'nullable', 'exists:users,id'],
        ];
    }
}
