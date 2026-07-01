<?php

namespace App\Http\Requests\Purchases;

use Illuminate\Foundation\Http\FormRequest;

class StoreSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageSuppliers() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,inactive'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function supplierData(): array
    {
        return [
            'name' => $this->input('name'),
            'phone' => $this->input('phone'),
            'company_name' => $this->input('company_name'),
            'address' => $this->input('address'),
            'opening_balance' => (float) ($this->input('opening_balance') ?? 0),
            'balance' => (float) ($this->input('opening_balance') ?? 0),
            'status' => $this->input('status', 'active'),
            'is_active' => $this->input('status', 'active') === 'active',
            'notes' => $this->input('notes'),
        ];
    }
}
