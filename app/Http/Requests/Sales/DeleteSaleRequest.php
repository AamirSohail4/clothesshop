<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;

class DeleteSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canDeleteSales() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
