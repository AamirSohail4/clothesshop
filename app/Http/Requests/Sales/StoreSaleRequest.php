<?php

namespace App\Http\Requests\Sales;

use App\Http\Requests\Sales\Concerns\ValidatesSalePayload;
use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
{
    use ValidatesSalePayload;

    public function authorize(): bool
    {
        return $this->user()?->canManageSales() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareSaleValidation();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->saleValidationRules();
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $this->validateSaleBusinessRules($validator);
            $this->validateSaleStockForStore($validator);
        });
    }
}
