<?php

namespace App\Http\Requests\Accounting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageExpenses() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'category' => ['required', 'string', 'max:100'],
            'payment_method' => ['required', Rule::in(['cash', 'bank', 'cheque'])],
            'description' => ['required', 'string', 'min:3', 'max:500'],
            'reference_number' => ['nullable', 'string', 'max:100'],
        ];
    }
}
