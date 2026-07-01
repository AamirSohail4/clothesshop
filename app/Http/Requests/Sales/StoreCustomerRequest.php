<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canCreateCustomers() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function customerData(): array
    {
        return [
            'name' => $this->input('name'),
            'phone' => $this->input('phone') ?: null,
            'address' => $this->input('address') ?: null,
            'credit_limit' => $this->input('credit_limit', 0) ?: 0,
            'opening_balance' => 0,
            'balance' => 0,
            'is_active' => true,
        ];
    }
}
