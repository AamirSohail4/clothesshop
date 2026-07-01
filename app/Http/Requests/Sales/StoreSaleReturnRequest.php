<?php

namespace App\Http\Requests\Sales;

use App\Enums\RefundType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canProcessSaleReturns() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sale_id' => ['required', 'exists:sales,id'],
            'return_date' => ['required', 'date'],
            'refund_type' => ['required', Rule::enum(RefundType::class)],
            'reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.sale_item_id' => [
                'required',
                Rule::exists('sale_items', 'id')->where(fn ($query) => $query->where('sale_id', $this->input('sale_id'))),
            ],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'sale_id' => 'sale invoice',
            'lines.*.sale_item_id' => 'return line',
            'lines.*.quantity' => 'return quantity',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function returnData(): array
    {
        return [
            'sale_id' => (int) $this->input('sale_id'),
            'return_date' => $this->input('return_date'),
            'refund_type' => $this->input('refund_type'),
            'reason' => $this->input('reason') ?: null,
            'notes' => $this->input('notes') ?: null,
            'lines' => collect($this->input('lines', []))
                ->filter(fn ($line) => (float) ($line['quantity'] ?? 0) > 0)
                ->values()
                ->all(),
        ];
    }
}
