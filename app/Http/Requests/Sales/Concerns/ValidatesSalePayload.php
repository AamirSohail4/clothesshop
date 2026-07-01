<?php

namespace App\Http\Requests\Sales\Concerns;

use App\Enums\PaymentMode;
use App\Enums\PaymentType;
use App\Models\Product;
use App\Services\ProductUnitService;
use App\Services\Sales\SalePaymentService;
use App\Services\Sales\WalkInCustomerService;
use App\Services\StockService;

trait ValidatesSalePayload
{
    protected function prepareSaleValidation(): void
    {
        $customerId = $this->input('customer_id');

        if ($customerId === 'walk-in' || $customerId === '' || $customerId === null) {
            $this->merge(['customer_id' => app(WalkInCustomerService::class)->id()]);
        }

        if ($this->input('payment_mode') === PaymentMode::Credit->value) {
            $this->merge(['paid_amount' => 0]);
        }

        $lines = collect($this->input('lines', []))
            ->filter(fn ($line) => filled($line['product_id'] ?? null))
            ->values()
            ->all();

        $this->merge(['lines' => $lines]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function saleValidationRules(): array
    {
        return [
            '_form_token' => ['required', 'string', 'max:100'],
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'sale_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'customer_reference' => ['nullable', 'string', 'max:100'],
            'payment_mode' => ['required', \Illuminate\Validation\Rule::enum(PaymentMode::class)],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'loading_charges' => ['nullable', 'numeric', 'min:0'],
            'transport_charges' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'exists:products,id'],
            'lines.*.description' => ['nullable', 'string', 'max:1000'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_id' => ['nullable', 'exists:units,id'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'lines.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lines.required' => 'Add at least one product before saving the sale.',
            'lines.min' => 'Add at least one product before saving the sale.',
            'lines.*.product_id.required' => 'Select a product for each line.',
            'lines.*.product_id.exists' => 'One or more selected products are invalid.',
            'lines.*.quantity.required' => 'Enter a quantity for each product line.',
            'lines.*.quantity.gt' => 'Quantity must be greater than zero.',
            'lines.*.unit_price.required' => 'Enter a selling price for each product line.',
            'lines.*.unit_price.min' => 'Selling price cannot be negative.',
            'lines.*.discount_amount.min' => 'Line discount cannot be negative.',
            'discount.min' => 'Invoice discount cannot be negative.',
            'loading_charges.min' => 'Loading charges cannot be negative.',
            'transport_charges.min' => 'Transport charges cannot be negative.',
            'paid_amount.min' => 'Paid amount cannot be negative.',
            'customer_id.required' => 'Customer is required.',
            'customer_id.exists' => 'The selected customer is invalid.',
            'warehouse_id.required' => 'Select a warehouse before saving.',
            '_form_token.required' => 'Your session expired. Refresh the page and try again.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'customer_id' => 'customer',
            'warehouse_id' => 'warehouse',
            'sale_date' => 'sale date',
            'discount' => 'discount',
            'loading_charges' => 'loading charges',
            'transport_charges' => 'transport charges',
            'paid_amount' => 'paid amount',
            'lines.*.quantity' => 'quantity',
            'lines.*.unit_price' => 'selling price',
            'lines.*.discount_amount' => 'line discount',
        ];
    }

    protected function validateSaleBusinessRules($validator): void
    {
        if ($this->estimateGrandTotal() <= 0) {
            $validator->errors()->add(
                'grand_total',
                'Grand total must be greater than zero. Check product quantities, prices, and discounts.'
            );
        }

        foreach ($this->input('lines', []) as $index => $line) {
            $qty = (float) ($line['quantity'] ?? 0);
            $rate = (float) ($line['unit_price'] ?? 0);
            $lineDiscount = (float) ($line['discount_amount'] ?? 0);
            $lineSubtotal = ($qty * $rate) - $lineDiscount;

            if ($lineDiscount > ($qty * $rate)) {
                $validator->errors()->add(
                    "lines.{$index}.discount_amount",
                    'Line discount cannot be greater than the line amount.'
                );
            }

            if ($lineSubtotal < 0) {
                $validator->errors()->add(
                    "lines.{$index}.unit_price",
                    'Line amount cannot be negative after discount.'
                );
            }
        }

        $this->validateSalePaymentRules($validator);
    }

    protected function validateSalePaymentRules($validator): void
    {
        $paymentService = app(SalePaymentService::class);
        $mode = PaymentMode::from($this->input('payment_mode'));
        $paidAmount = (float) ($this->input('paid_amount') ?? 0);
        $grandTotal = $this->estimateGrandTotal();
        $paymentType = PaymentType::resolve($mode, $paidAmount, $grandTotal);

        if ($paymentService->requiresCustomer($paymentType) && ! $this->input('customer_id')) {
            $validator->errors()->add(
                'customer_id',
                'Customer is required for partial payments and credit sales.'
            );
        }

        if ($mode === PaymentMode::Credit && $paidAmount > 0) {
            $validator->errors()->add('paid_amount', 'Credit sales cannot include an upfront payment.');
        }

        if ($mode->requiresReference() && ! trim((string) $this->input('payment_reference'))) {
            $validator->errors()->add(
                'payment_reference',
                $mode->referenceLabel().' is required.'
            );
        }
    }

    protected function validateSaleStockForStore($validator): void
    {
        $warehouseId = (int) $this->input('warehouse_id');
        $lines = $this->input('lines', []);
        $productTotals = [];
        $lineIndexesByProduct = [];

        foreach ($lines as $index => $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $qty = (float) ($line['quantity'] ?? 0);
            $unitId = isset($line['unit_id']) && $line['unit_id'] !== ''
                ? (int) $line['unit_id']
                : null;

            if (! $productId) {
                continue;
            }

            $product = Product::query()->with(['unit', 'unitConversions.unit'])->find($productId);
            $unitService = app(ProductUnitService::class);
            $stockQty = $product
                ? $unitService->toStockQuantity($product, $qty, $unitId)
                : $qty;

            $productTotals[$productId] = ($productTotals[$productId] ?? 0) + $stockQty;
            $lineIndexesByProduct[$productId][] = $index;
        }

        foreach ($productTotals as $productId => $totalRequestedStock) {
            $product = Product::query()->with(['unit', 'unitConversions.unit'])->find($productId);
            $productName = $product?->name ?? 'Product';
            $availableStock = app(StockService::class)->getAvailableQuantity($productId, $warehouseId);
            $unitService = app(ProductUnitService::class);

            if ($availableStock <= 0) {
                foreach ($lineIndexesByProduct[$productId] as $index) {
                    $validator->errors()->add(
                        "lines.{$index}.product_id",
                        "{$productName} is out of stock."
                    );
                }

                continue;
            }

            if ($totalRequestedStock > $availableStock) {
                foreach ($lineIndexesByProduct[$productId] as $index) {
                    $line = $lines[$index];
                    $lineQty = (float) ($line['quantity'] ?? 0);
                    $lineUnitId = isset($line['unit_id']) && $line['unit_id'] !== ''
                        ? (int) $line['unit_id']
                        : null;
                    $lineStockQty = $product
                        ? $unitService->toStockQuantity($product, $lineQty, $lineUnitId)
                        : $lineQty;
                    $remainingStock = max(0, $availableStock - ($totalRequestedStock - $lineStockQty));
                    $maxForLine = $product
                        ? $unitService->fromStockQuantityToUnit($product, $remainingStock, $unitService->resolveLineUnitId($product, $lineUnitId))
                        : $remainingStock;
                    $lineUnit = $product ? $unitService->saleUnitAbbreviation($product, $unitService->resolveLineUnitId($product, $lineUnitId)) : '';
                    $validator->errors()->add(
                        "lines.{$index}.quantity",
                        "Insufficient stock for {$productName}. Available: {$unitService->formatStockAvailability($product, $availableStock)}. Max for this line: ".number_format($maxForLine, 3)." {$lineUnit}."
                    );
                }
            }
        }
    }

    protected function estimateGrandTotal(): float
    {
        $subtotal = collect($this->input('lines', []))->sum(function ($line) {
            $qty = (float) ($line['quantity'] ?? 0);
            $rate = (float) ($line['unit_price'] ?? 0);
            $discount = (float) ($line['discount_amount'] ?? 0);

            return max(0, ($qty * $rate) - $discount);
        });

        $discount = (float) ($this->input('discount') ?? 0);
        $loading = (float) ($this->input('loading_charges') ?? 0);
        $transport = (float) ($this->input('transport_charges') ?? 0);
        $tax = (float) ($this->input('tax') ?? 0);

        return max(0, round($subtotal - $discount + $loading + $transport + $tax, 2));
    }

    /**
     * @return array<string, mixed>
     */
    public function saleData(): array
    {
        return [
            'customer_id' => (int) $this->input('customer_id'),
            'warehouse_id' => (int) $this->input('warehouse_id'),
            'sale_date' => $this->input('sale_date'),
            'due_date' => $this->input('due_date') ?: null,
            'customer_reference' => $this->input('customer_reference') ?: null,
            'payment_mode' => $this->input('payment_mode'),
            'paid_amount' => (float) ($this->input('paid_amount') ?? 0),
            'payment_reference' => $this->input('payment_reference') ?: null,
            'discount_amount' => (float) ($this->input('discount') ?? 0),
            'loading_charges' => (float) ($this->input('loading_charges') ?? 0),
            'transport_charges' => (float) ($this->input('transport_charges') ?? 0),
            'tax_amount' => (float) ($this->input('tax') ?? 0),
            'notes' => $this->input('notes'),
            'terms' => $this->input('terms'),
            'lines' => collect($this->input('lines', []))->values()->map(fn ($line) => [
                'product_id' => (int) $line['product_id'],
                'description' => $line['description'] ?? null,
                'quantity' => (float) $line['quantity'],
                'unit_id' => isset($line['unit_id']) && $line['unit_id'] !== ''
                    ? (int) $line['unit_id']
                    : null,
                'unit_price' => (float) $line['unit_price'],
                'discount_amount' => (float) ($line['discount_amount'] ?? 0),
            ])->all(),
        ];
    }
}
