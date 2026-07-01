<?php

namespace App\Http\Requests\Purchases;

use App\Models\Product;
use App\Services\ProductUnitService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManagePurchases() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'purchase_date' => ['required', 'date'],
            'payment_method' => ['required', 'in:cash,bank'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'payment_remarks' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'exists:products,id'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_id' => ['nullable', 'exists:units,id'],
            'lines.*.unit_price' => ['required', 'numeric', 'gt:0'],
            'lines.*.sale_unit_price' => ['nullable', 'numeric', 'gt:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'supplier_id' => 'supplier',
            'payment_reference' => 'payment receipt number',
            'lines' => 'products',
            'lines.*.product_id' => 'product',
            'lines.*.quantity' => 'quantity',
            'lines.*.unit_id' => 'unit',
            'lines.*.unit_price' => 'unit price',
            'lines.*.sale_unit_price' => 'sale price',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->input('payment_method') !== 'bank') {
                return;
            }

            if ((float) ($this->input('paid_amount') ?? 0) <= 0) {
                return;
            }

            if (! trim((string) $this->input('payment_reference'))) {
                $validator->errors()->add(
                    'payment_reference',
                    'Payment receipt number is required for bank payments.',
                );
            }
        });

        $validator->after(function (Validator $validator) {
            $unitService = app(ProductUnitService::class);

            foreach ($this->input('lines', []) as $index => $line) {
                $productId = (int) ($line['product_id'] ?? 0);
                $unitId = (int) ($line['unit_id'] ?? 0);

                if (! $productId) {
                    continue;
                }

                $product = Product::query()->with(['unit', 'saleUnit'])->find($productId);

                if (! $product) {
                    continue;
                }

                if (! $unitId) {
                    $unitId = (int) $product->unit_id;
                }

                if (! $unitService->isAllowedPurchaseUnit($product, $unitId)) {
                    $validator->errors()->add(
                        "lines.{$index}.unit_id",
                        __('purchases.invalid_purchase_unit', ['product' => $product->name]),
                    );
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function purchaseData(): array
    {
        return [
            'supplier_id' => (int) $this->input('supplier_id'),
            'warehouse_id' => (int) $this->input('warehouse_id'),
            'purchase_date' => $this->input('purchase_date'),
            'payment_method' => $this->input('payment_method', 'cash'),
            'paid_amount' => (float) ($this->input('paid_amount') ?? 0),
            'payment_reference' => $this->input('payment_reference') ?: null,
            'payment_remarks' => $this->input('payment_remarks'),
            'notes' => $this->input('notes'),
            'lines' => collect($this->input('lines', []))
                ->filter(fn ($line) => ! empty($line['product_id']))
                ->map(fn ($line) => [
                    'product_id' => (int) $line['product_id'],
                    'quantity' => (float) $line['quantity'],
                    'unit_id' => isset($line['unit_id']) && $line['unit_id'] !== ''
                        ? (int) $line['unit_id']
                        : null,
                    'unit_price' => (float) $line['unit_price'],
                    'sale_unit_price' => isset($line['sale_unit_price']) && $line['sale_unit_price'] !== ''
                        ? (float) $line['sale_unit_price']
                        : null,
                ])
                ->values()
                ->all(),
        ];
    }
}
