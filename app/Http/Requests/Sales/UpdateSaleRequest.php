<?php

namespace App\Http\Requests\Sales;

use App\Enums\SaleStatus;
use App\Http\Requests\Sales\Concerns\ValidatesSalePayload;
use App\Models\Sale;
use App\Services\SaleService;

class UpdateSaleRequest extends StoreSaleRequest
{
    public function authorize(): bool
    {
        /** @var Sale $sale */
        $sale = $this->route('sale');

        return $this->user()?->canEditSales() === true
            && $sale->status !== SaleStatus::Cancelled;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareSaleValidation();
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            /** @var Sale $sale */
            $sale = $this->route('sale');

            $this->validateSaleBusinessRules($validator);

            if ($sale->status === SaleStatus::Draft) {
                $this->validateSaleStockForStore($validator);

                return;
            }

            $this->validateConfirmedStockDelta($validator, $sale);
        });
    }

    protected function validateConfirmedStockDelta($validator, Sale $sale): void
    {
        $sale->loadMissing(['items.product']);
        $oldQtyByProduct = [];
        $unitService = app(\App\Services\ProductUnitService::class);

        foreach ($sale->items as $item) {
            $product = $item->product;

            if (! $product) {
                continue;
            }

            $stockQty = $unitService->toStockQuantityFromUnit($product, (float) $item->quantity, (int) $item->unit_id);
            $oldQtyByProduct[$item->product_id] = ($oldQtyByProduct[$item->product_id] ?? 0) + $stockQty;
        }

        $errors = app(SaleService::class)->validateStockDeltaForEdit(
            $oldQtyByProduct,
            collect($this->input('lines', []))->values()->map(fn ($line) => [
                'product_id' => (int) ($line['product_id'] ?? 0),
                'quantity' => (float) ($line['quantity'] ?? 0),
                'unit_id' => isset($line['unit_id']) && $line['unit_id'] !== ''
                    ? (int) $line['unit_id']
                    : null,
            ])->all(),
            (int) $this->input('warehouse_id'),
            (int) $sale->warehouse_id,
        );

        foreach ($errors as $error) {
            $validator->errors()->add('lines', $error);
        }
    }
}
