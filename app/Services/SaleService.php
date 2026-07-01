<?php

namespace App\Services;

use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleNote;
use App\Models\SalePayment;
use App\Models\SaleStatusHistory;
use App\Services\Sales\CustomerCreditService;
use App\Services\Sales\SaleAuditService;
use App\Services\Sales\SaleInvoiceNumberService;
use App\Services\Sales\SalePaymentService;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SaleService
{
    public function __construct(
        protected StockService $stockService,
        protected LedgerService $ledgerService,
        protected SaleInvoiceNumberService $invoiceNumberService,
        protected SalePaymentService $paymentService,
        protected SaleAuditService $auditService,
        protected ProductUnitService $unitService,
        protected CustomerCreditService $customerCreditService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveDraft(array $data, ?Sale $sale = null): Sale
    {
        return DB::transaction(function () use ($data, $sale) {
            $lines = $data['lines'];
            $notes = $data['notes'] ?? null;
            $terms = $data['terms'] ?? null;
            unset($data['lines'], $data['notes'], $data['terms']);

            $loadingCharges = (float) ($data['loading_charges'] ?? 0);
            $transportCharges = (float) ($data['transport_charges'] ?? 0);
            unset($data['loading_charges'], $data['transport_charges']);

            $subtotal = $this->calculateLinesSubtotal($lines);
            $discountAmount = (float) ($data['discount_amount'] ?? 0);
            $taxAmount = (float) ($data['tax_amount'] ?? 0);
            $shippingAmount = round($loadingCharges + $transportCharges, 2);
            $grandTotal = max(0, round($subtotal - $discountAmount + $shippingAmount + $taxAmount, 2));
            $paidAmount = round((float) ($data['paid_amount'] ?? 0), 2);

            $payload = [
                ...$data,
                'shipping_amount' => $shippingAmount,
                'loading_charges' => $loadingCharges,
                'transport_charges' => $transportCharges,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'balance_due' => max(0, round($grandTotal - $paidAmount, 2)),
                'payment_status' => $this->paymentService->resolvePaymentStatus($paidAmount, $grandTotal),
                'updated_by' => Auth::id(),
            ];

            if ($sale) {
                $sale->update($payload);
                $sale->items()->delete();
            } else {
                $sale = Sale::query()->create([
                    ...$payload,
                    'status' => SaleStatus::Draft,
                    'created_by' => Auth::id(),
                ]);
            }

            foreach ($lines as $index => $line) {
                $product = Product::query()->with(['unit', 'saleUnit'])->findOrFail($line['product_id']);

                $this->createSaleItem($sale, $product, $line, $index + 1);
            }

            return $sale->fresh(['items.product', 'customer', 'warehouse']);
        });
    }

    /**
     * Update a confirmed sale — adjusts stock, ledger, and payments with audit trail.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateConfirmedSale(array $data, Sale $sale): Sale
    {
        return DB::transaction(function () use ($data, $sale) {
            if ($sale->status === SaleStatus::Draft) {
                throw new InvalidArgumentException('Use saveDraft for draft sales.');
            }

            if ($sale->status === SaleStatus::Cancelled) {
                throw new InvalidArgumentException('Cancelled sales cannot be edited.');
            }

            if ($sale->hasConfirmedReturns()) {
                throw new InvalidArgumentException(__('sales.cannot_modify_with_returns'));
            }

            $sale->load(['items.product', 'warehouse', 'salePayments']);
            $before = $this->auditService->snapshot($sale);

            $lines = $data['lines'];
            unset($data['lines'], $data['notes'], $data['terms']);

            $loadingCharges = (float) ($data['loading_charges'] ?? 0);
            $transportCharges = (float) ($data['transport_charges'] ?? 0);
            unset($data['loading_charges'], $data['transport_charges']);

            $paymentReference = $data['payment_reference'] ?? null;
            unset($data['payment_reference']);

            $previousCustomerId = $sale->customer_id;
            $previousGrandTotal = (float) $sale->grand_total;
            $previousPaidAmount = (float) $sale->paid_amount;
            $previousCashPaid = $this->paymentService->cashPaidOnSale($sale);
            $previousWarehouseId = (int) $sale->warehouse_id;
            $oldQtyByProduct = [];

            foreach ($sale->items as $item) {
                $product = $item->product ?? Product::query()->with(['unit', 'unitConversions.unit', 'saleUnit'])->find($item->product_id);

                if (! $product) {
                    continue;
                }

                $stockQty = $this->itemStockQuantity($product, $item);
                $oldQtyByProduct[$item->product_id] = ($oldQtyByProduct[$item->product_id] ?? 0) + $stockQty;
            }

            $warehouseId = (int) $data['warehouse_id'];
            $stockErrors = $this->validateStockDelta($oldQtyByProduct, $lines, $warehouseId, $previousWarehouseId);

            if ($stockErrors !== []) {
                throw new InvalidArgumentException(implode(' ', $stockErrors));
            }

            $subtotal = $this->calculateLinesSubtotal($lines);
            $discountAmount = (float) ($data['discount_amount'] ?? 0);
            $taxAmount = (float) ($data['tax_amount'] ?? 0);
            $shippingAmount = round($loadingCharges + $transportCharges, 2);
            $grandTotal = max(0, round($subtotal - $discountAmount + $shippingAmount + $taxAmount, 2));
            $paymentMode = PaymentMode::from($data['payment_mode']);
            $normalized = $this->paymentService->normalizeAmounts(
                $paymentMode,
                (float) ($data['paid_amount'] ?? 0),
                $grandTotal,
            );

            $sale->update([
                ...$data,
                'payment_mode' => $paymentMode,
                'shipping_amount' => $shippingAmount,
                'loading_charges' => $loadingCharges,
                'transport_charges' => $transportCharges,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
                'paid_amount' => $normalized['paid_amount'],
                'balance_due' => $normalized['balance_due'],
                'payment_status' => $normalized['payment_status'],
                'status' => $normalized['paid_amount'] >= $grandTotal && $grandTotal > 0
                    ? SaleStatus::Paid
                    : $sale->status,
                'updated_by' => Auth::id(),
            ]);

            $sale->items()->delete();

            foreach ($lines as $index => $line) {
                $product = Product::query()->with(['unit', 'saleUnit'])->findOrFail($line['product_id']);

                $this->createSaleItem($sale, $product, $line, $index + 1);
            }

            $stockChanges = $this->applyStockChanges(
                $sale,
                $lines,
                $warehouseId,
                $oldQtyByProduct,
                $previousWarehouseId,
            );

            $this->paymentService->syncSalePayments(
                $sale->fresh(),
                $normalized['paid_amount'],
                $paymentMode,
                $paymentReference,
            );

            $this->ledgerService->updateCustomerSale(
                $sale->fresh(['salePayments']),
                $previousCustomerId,
                $previousGrandTotal,
                $previousPaidAmount,
                $previousCashPaid,
            );

            $sale = $sale->fresh(['items.product.unit', 'customer', 'warehouse', 'salePayments']);
            $after = $this->auditService->snapshot($sale);

            $this->auditService->log($sale, 'updated', $before, $after, [
                'stock' => $stockChanges,
                'ledger' => [
                    'previous_customer_id' => $previousCustomerId,
                    'previous_grand_total' => $previousGrandTotal,
                    'previous_paid_amount' => $previousPaidAmount,
                ],
                'payment' => [
                    'previous_paid_amount' => $previousPaidAmount,
                    'new_paid_amount' => $normalized['paid_amount'],
                    'payment_mode' => $paymentMode->value,
                ],
            ]);

            return $sale;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDraft(array $data, Sale $sale): Sale
    {
        $before = $this->auditService->snapshot($sale);
        $sale = $this->saveDraft($data, $sale);
        $after = $this->auditService->snapshot($sale);

        $this->auditService->log($sale, 'draft_updated', $before, $after);

        return $sale;
    }

    public function calculateTotals(Sale $sale): void
    {
        $sale->loadMissing('items');

        $subtotal = round($sale->items->sum(fn (SaleItem $item) => (float) $item->line_total), 2);
        $grandTotal = max(0, round(
            $subtotal - (float) $sale->discount_amount + (float) $sale->shipping_amount + (float) $sale->tax_amount,
            2
        ));
        $paidAmount = (float) $sale->paid_amount;

        $sale->update([
            'subtotal' => $subtotal,
            'grand_total' => $grandTotal,
            'balance_due' => max(0, round($grandTotal - $paidAmount, 2)),
            'payment_status' => $this->paymentService->resolvePaymentStatus($paidAmount, $grandTotal),
        ]);
    }

    public function generateNumber(): string
    {
        return $this->invoiceNumberService->generate();
    }

    /**
     * Create a confirmed sale, items, stock movements, and notes in one transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function storeSale(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            $lines = $data['lines'];
            $notes = $data['notes'] ?? null;
            $terms = $data['terms'] ?? null;
            unset($data['lines'], $data['notes'], $data['terms']);

            $loadingCharges = (float) ($data['loading_charges'] ?? 0);
            $transportCharges = (float) ($data['transport_charges'] ?? 0);
            unset($data['loading_charges'], $data['transport_charges']);

            $paymentReference = $data['payment_reference'] ?? null;
            unset($data['payment_reference']);

            $warehouseId = (int) $data['warehouse_id'];
            $stockErrors = $this->validateStockForLines($lines, $warehouseId);

            if ($stockErrors !== []) {
                throw new InvalidArgumentException(implode(' ', $stockErrors));
            }

            $subtotal = $this->calculateLinesSubtotal($lines);
            $discountAmount = (float) ($data['discount_amount'] ?? 0);
            $taxAmount = (float) ($data['tax_amount'] ?? 0);
            $shippingAmount = round($loadingCharges + $transportCharges, 2);
            $grandTotal = max(0, round($subtotal - $discountAmount + $shippingAmount + $taxAmount, 2));
            $paymentMode = PaymentMode::from($data['payment_mode']);
            $normalized = $this->paymentService->resolveWithCustomerAdvance(
                $paymentMode,
                (float) ($data['paid_amount'] ?? 0),
                $grandTotal,
                $this->customerAdvanceForSale((int) ($data['customer_id'] ?? 0)),
            );
            $paidAmount = $normalized['paid_amount'];
            $balanceDue = $normalized['balance_due'];

            $sale = Sale::query()->create([
                ...$data,
                'payment_mode' => $paymentMode,
                'shipping_amount' => $shippingAmount,
                'loading_charges' => $loadingCharges,
                'transport_charges' => $transportCharges,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'balance_due' => $balanceDue,
                'status' => SaleStatus::Confirmed,
                'payment_status' => $normalized['payment_status'],
                'confirmed_at' => now(),
                'created_by' => Auth::id(),
            ]);

            $warehouse = $sale->warehouse()->firstOrFail();

            foreach ($lines as $index => $line) {
                $product = Product::query()->with(['unit', 'saleUnit'])->findOrFail($line['product_id']);

                $this->createSaleItem($sale, $product, $line, $index + 1);
            }

            foreach ($lines as $line) {
                $product = Product::query()->with(['unit', 'saleUnit'])->findOrFail($line['product_id']);

                $this->stockService->deductForSale(
                    $product,
                    $warehouse,
                    $this->lineStockQuantity($product, $line),
                    $sale,
                    "Sale {$sale->sale_number}",
                );
            }

            if ($normalized['cash_paid'] > 0) {
                $this->paymentService->recordPayment(
                    $sale,
                    $normalized['cash_paid'],
                    $paymentMode,
                    $paymentReference,
                    $normalized['payment_type']->label(),
                );
            }

            if ($normalized['advance_applied'] > 0) {
                $this->paymentService->recordAdvanceApplication($sale, $normalized['advance_applied']);
            }

            if ($sale->customer_id) {
                $this->ledgerService->recordCustomerSale($sale);
            }

            SaleStatusHistory::query()->create([
                'sale_id' => $sale->id,
                'from_status' => null,
                'to_status' => SaleStatus::Confirmed->value,
                'reason' => 'Sale created',
                'metadata' => [
                    'payment_type' => $normalized['payment_type']->value,
                    'payment_mode' => $paymentMode->value,
                ],
                'created_by' => Auth::id(),
            ]);

            if ($notes) {
                SaleNote::query()->create([
                    'sale_id' => $sale->id,
                    'note_type' => 'internal',
                    'content' => $notes,
                    'created_by' => Auth::id(),
                ]);
            }

            if ($terms) {
                SaleNote::query()->create([
                    'sale_id' => $sale->id,
                    'note_type' => 'terms',
                    'content' => $terms,
                    'created_by' => Auth::id(),
                ]);
            }

            return $sale->fresh(['items.product.unit', 'customer', 'warehouse', 'salePayments']);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    protected function calculateLinesSubtotal(array $lines): float
    {
        return round(collect($lines)->sum(fn ($line) => $this->calculateLineTotal($line)), 2);
    }

    /**
     * @param  array<string, mixed>  $line
     */
    protected function calculateLineTotal(array $line): float
    {
        return max(0, round(
            ((float) $line['quantity'] * (float) $line['unit_price']) - (float) ($line['discount_amount'] ?? 0),
            2
        ));
    }

    protected function customerAdvanceForSale(int $customerId): float
    {
        if ($customerId <= 0) {
            return 0.0;
        }

        $customer = Customer::query()->lockForUpdate()->find($customerId);

        if (! $customer) {
            return 0.0;
        }

        return $this->customerCreditService->advanceCredit($customer);
    }

    protected function validateStockForLines(array $lines, int $warehouseId): array
    {
        return app(StockService::class)->validateLinesAgainstStock(
            collect($lines)->values()->map(fn ($line, $index) => [
                'product_id' => (int) ($line['product_id'] ?? 0),
                'quantity' => (float) ($line['quantity'] ?? 0),
                'unit_id' => $line['unit_id'] ?? null,
            ])->all(),
            $warehouseId,
        );
    }

    public function confirm(Sale $sale): Sale
    {
        return DB::transaction(function () use ($sale) {
            if ($sale->status !== SaleStatus::Draft) {
                throw new InvalidArgumentException('Only draft sales can be confirmed.');
            }

            $sale->load(['items.product', 'warehouse']);

            if ($sale->items->isEmpty()) {
                throw new InvalidArgumentException('Cannot confirm a sale with no line items.');
            }

            $stockErrors = $this->validateStockForSale($sale);

            if ($stockErrors !== []) {
                throw new InvalidArgumentException(implode(' ', $stockErrors));
            }

            foreach ($sale->items as $item) {
                $product = $item->product()->with(['unit', 'saleUnit'])->firstOrFail();

                $this->stockService->deductForSale(
                    $product,
                    $sale->warehouse,
                    $this->itemStockQuantity($product, $item),
                    $sale,
                    "Sale {$sale->number}",
                );
            }

            $normalized = $this->paymentService->resolveWithCustomerAdvance(
                $sale->payment_mode,
                (float) $sale->paid_amount,
                (float) $sale->grand_total,
                $this->customerAdvanceForSale((int) $sale->customer_id),
            );

            $sale->update([
                'paid_amount' => $normalized['paid_amount'],
                'balance_due' => $normalized['balance_due'],
                'payment_status' => $normalized['payment_status'],
            ]);

            if ($normalized['cash_paid'] > 0) {
                $this->paymentService->recordPayment(
                    $sale,
                    $normalized['cash_paid'],
                    $sale->payment_mode,
                    null,
                    $normalized['payment_type']->label(),
                );
            }

            if ($normalized['advance_applied'] > 0) {
                $this->paymentService->recordAdvanceApplication($sale, $normalized['advance_applied']);
            }

            if ($sale->customer_id) {
                $this->ledgerService->recordCustomerSale($sale);
            }

            $sale->update([
                'status' => SaleStatus::Confirmed,
                'confirmed_at' => now(),
            ]);

            return $sale->fresh(['items', 'customer', 'warehouse']);
        });
    }

    public function cancel(Sale $sale): Sale
    {
        return DB::transaction(function () use ($sale) {
            if ($sale->status === SaleStatus::Cancelled) {
                throw new InvalidArgumentException('Sale is already cancelled.');
            }

            if ($sale->hasConfirmedReturns()) {
                throw new InvalidArgumentException(__('sales.cannot_modify_with_returns'));
            }

            if ($sale->status === SaleStatus::Draft) {
                $sale->update(['status' => SaleStatus::Cancelled]);

                return $sale->fresh();
            }

            $sale->load(['items.product', 'warehouse']);

            foreach ($sale->items as $item) {
                $product = $item->product()->with(['unit', 'saleUnit'])->firstOrFail();

                $this->stockService->increase(
                    $product,
                    $sale->warehouse,
                    $this->itemStockQuantity($product, $item),
                    StockMovementType::CancelReversal,
                    $sale,
                    "Cancel sale {$sale->number}",
                );
            }

            $this->ledgerService->reverseCustomerSale($sale);

            $sale->update(['status' => SaleStatus::Cancelled]);

            return $sale->fresh(['items', 'customer', 'warehouse']);
        });
    }

    public function softDelete(Sale $sale): void
    {
        DB::transaction(function () use ($sale) {
            if ($sale->trashed()) {
                throw new InvalidArgumentException('Sale is already deleted.');
            }

            if ($sale->hasConfirmedReturns()) {
                throw new InvalidArgumentException(__('sales.cannot_modify_with_returns'));
            }

            $sale->load(['items.product', 'warehouse', 'salePayments']);
            $before = $this->auditService->snapshot($sale);
            $stockRestored = [];
            $ledgerReversed = false;

            if ($sale->status !== SaleStatus::Draft && $sale->status !== SaleStatus::Cancelled) {
                foreach ($sale->items as $item) {
                    $product = $item->product()->with(['unit', 'saleUnit'])->firstOrFail();
                    $stockQty = $this->itemStockQuantity($product, $item);

                    $this->stockService->increase(
                        $product,
                        $sale->warehouse,
                        $stockQty,
                        StockMovementType::CancelReversal,
                        $sale,
                        "Soft delete {$sale->sale_number}",
                    );

                    $stockRestored[] = [
                        'product_id' => $item->product_id,
                        'product_name' => $item->product_name,
                        'quantity' => $stockQty,
                        'warehouse_id' => $sale->warehouse_id,
                    ];
                }

                if ($sale->customer_id) {
                    $this->ledgerService->reverseCustomerSale($sale);
                    $ledgerReversed = true;
                }

                $sale->update([
                    'status' => SaleStatus::Cancelled,
                    'cancelled_at' => now(),
                    'updated_by' => Auth::id(),
                ]);
            }

            $this->auditService->log($sale, 'deleted', $before, null, [
                'soft_deleted' => true,
                'stock_restored' => $stockRestored,
                'ledger_reversed' => $ledgerReversed,
            ]);

            $sale->delete();
        });
    }

    /**
     * @return list<string>
     */
    public function validateStockForSale(Sale $sale): array
    {
        $sale->loadMissing(['items.product', 'warehouse']);

        $lines = $sale->items->map(fn (SaleItem $item) => [
            'product_id' => $item->product_id,
            'quantity' => (float) $item->quantity,
            'unit_id' => $item->unit_id,
        ])->all();

        return $this->validateStockForLines($lines, $sale->warehouse_id);
    }

    public function recordPayment(Sale $sale, float $amount, PaymentMode $mode): void
    {
        DB::transaction(function () use ($sale, $amount, $mode) {
            if (! $sale->customer_id) {
                throw new InvalidArgumentException('Sale has no customer for payment recording.');
            }

            if ($amount <= 0) {
                throw new InvalidArgumentException('Payment amount must be greater than zero.');
            }

            $payment = Payment::query()->create([
                'number' => $this->generatePaymentNumber(),
                'party_type' => PartyType::Customer,
                'party_id' => $sale->customer_id,
                'amount' => $amount,
                'mode' => $mode,
                'payment_date' => now(),
                'reference_type' => $sale->getMorphClass(),
                'reference_id' => $sale->id,
                'created_by' => Auth::id(),
            ]);

            $this->ledgerService->recordCustomerPayment($payment);

            $newPaidAmount = round((float) $sale->paid_amount + $amount, 2);
            $balanceDue = max(0, round((float) $sale->grand_total - $newPaidAmount, 2));

            $sale->update([
                'paid_amount' => $newPaidAmount,
                'balance_due' => $balanceDue,
                'payment_status' => $this->paymentService->resolvePaymentStatus($newPaidAmount, (float) $sale->grand_total),
                'status' => $newPaidAmount >= (float) $sale->grand_total
                    ? SaleStatus::Paid
                    : $sale->status,
            ]);
        });
    }

    protected function generatePaymentNumber(): string
    {
        return $this->nextNumber('PAY', Payment::class, 'number');
    }

    protected function nextNumber(string $prefix, string $modelClass, string $column): string
    {
        $datePrefix = $prefix.'-'.now()->format('Ymd').'-';
        $last = $modelClass::query()
            ->where($column, 'like', $datePrefix.'%')
            ->orderByDesc($column)
            ->value($column);

        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $datePrefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, float> Stock quantities keyed by product id
     */
    protected function aggregateLineStockQuantities(array $lines): array
    {
        $quantities = [];

        foreach ($lines as $line) {
            $productId = (int) ($line['product_id'] ?? 0);

            if (! $productId) {
                continue;
            }

            $product = Product::query()->with(['unit', 'unitConversions.unit', 'saleUnit'])->find($productId);
            $stockQty = $product
                ? $this->lineStockQuantity($product, $line)
                : (float) ($line['quantity'] ?? 0);

            $quantities[$productId] = ($quantities[$productId] ?? 0) + $stockQty;
        }

        return $quantities;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, float>
     *
     * @deprecated Use aggregateLineStockQuantities() for stock-aware totals.
     */
    protected function aggregateLineQuantities(array $lines): array
    {
        return $this->aggregateLineStockQuantities($lines);
    }

    /**
     * @param  array<int, float>  $oldQtyByProduct
     * @param  array<int, array<string, mixed>>  $newLines
     * @return list<string>
     */
    public function validateStockDeltaForEdit(
        array $oldQtyByProduct,
        array $newLines,
        int $newWarehouseId,
        int $previousWarehouseId,
    ): array {
        return $this->validateStockDelta($oldQtyByProduct, $newLines, $newWarehouseId, $previousWarehouseId);
    }

    /**
     * @param  array<int, float>  $oldQtyByProduct
     * @param  array<int, array<string, mixed>>  $newLines
     * @return list<string>
     */
    protected function validateStockDelta(
        array $oldQtyByProduct,
        array $newLines,
        int $newWarehouseId,
        int $previousWarehouseId,
    ): array {
        $newQtyByProduct = $this->aggregateLineStockQuantities($newLines);
        $errors = [];

        if ($previousWarehouseId === $newWarehouseId) {
            $productIds = array_unique(array_merge(array_keys($oldQtyByProduct), array_keys($newQtyByProduct)));

            foreach ($productIds as $productId) {
                $oldQty = $oldQtyByProduct[$productId] ?? 0;
                $newQty = $newQtyByProduct[$productId] ?? 0;
                $stockDelta = round($newQty - $oldQty, 6);

                if ($stockDelta <= 0) {
                    continue;
                }

                $product = Product::query()->with(['unit', 'saleUnit', 'unitConversions.unit'])->find($productId);

                if (! $product) {
                    continue;
                }

                $available = $this->stockService->getAvailableQuantity($productId, $newWarehouseId);

                if ($stockDelta > $available) {
                    $name = $product->name;
                    $errors[] = "Insufficient stock for {$name}. Available: {$this->unitService->formatStockAvailability($product, $available)}, additional required: {$this->unitService->formatStockAvailability($product, $stockDelta)}.";
                }
            }

            return $errors;
        }

        foreach ($newQtyByProduct as $productId => $stockRequested) {
            $product = Product::query()->with(['unit', 'saleUnit', 'unitConversions.unit'])->find($productId);

            if (! $product) {
                continue;
            }

            $available = $this->stockService->getAvailableQuantity($productId, $newWarehouseId);

            if ($stockRequested > $available) {
                $errors[] = "Insufficient stock for {$product->name} in the new warehouse. Available: {$this->unitService->formatStockAvailability($product, $available)}, requested: {$this->unitService->formatStockAvailability($product, $stockRequested)}.";
            }
        }

        return $errors;
    }

    /**
     * @param  array<int, float>  $oldQtyByProduct
     * @param  array<int, array<string, mixed>>  $newLines
     * @return list<array<string, mixed>>
     */
    protected function applyStockChanges(
        Sale $sale,
        array $newLines,
        int $newWarehouseId,
        array $oldQtyByProduct,
        int $previousWarehouseId,
    ): array {
        $newQtyByProduct = $this->aggregateLineStockQuantities($newLines);
        $changes = [];
        $notePrefix = "Sale edit {$sale->sale_number}";

        if ($previousWarehouseId === $newWarehouseId) {
            $warehouse = Warehouse::query()->findOrFail($newWarehouseId);
            $productIds = array_unique(array_merge(array_keys($oldQtyByProduct), array_keys($newQtyByProduct)));

            foreach ($productIds as $productId) {
                $oldQty = $oldQtyByProduct[$productId] ?? 0;
                $newQty = $newQtyByProduct[$productId] ?? 0;
                $stockDelta = round($newQty - $oldQty, 6);

                if ($stockDelta == 0.0) {
                    continue;
                }

                $product = Product::query()->with(['unit', 'saleUnit', 'unitConversions.unit'])->findOrFail($productId);

                if ($stockDelta > 0) {
                    $this->stockService->deductForSale(
                        $product,
                        $warehouse,
                        $stockDelta,
                        $sale,
                        "{$notePrefix}: additional stock out",
                    );
                } else {
                    $this->stockService->increase(
                        $product,
                        $warehouse,
                        abs($stockDelta),
                        StockMovementType::CancelReversal,
                        $sale,
                        "{$notePrefix}: stock returned",
                    );
                }

                $changes[] = [
                    'product_id' => $productId,
                    'warehouse_id' => $newWarehouseId,
                    'stock_delta' => $stockDelta,
                ];
            }

            return $changes;
        }

        $oldWarehouse = Warehouse::query()->findOrFail($previousWarehouseId);
        $newWarehouse = Warehouse::query()->findOrFail($newWarehouseId);

        foreach ($oldQtyByProduct as $productId => $stockQty) {
            if ($stockQty <= 0) {
                continue;
            }

            $product = Product::query()->with(['unit', 'saleUnit', 'unitConversions.unit'])->findOrFail($productId);

            $this->stockService->increase(
                $product,
                $oldWarehouse,
                $stockQty,
                StockMovementType::CancelReversal,
                $sale,
                "{$notePrefix}: returned from warehouse change",
            );

            $changes[] = [
                'product_id' => $productId,
                'warehouse_id' => $previousWarehouseId,
                'stock_delta' => -$stockQty,
                'reason' => 'warehouse_change_return',
            ];
        }

        foreach ($newQtyByProduct as $productId => $stockQty) {
            if ($stockQty <= 0) {
                continue;
            }

            $product = Product::query()->with(['unit', 'saleUnit', 'unitConversions.unit'])->findOrFail($productId);

            $this->stockService->deductForSale(
                $product,
                $newWarehouse,
                $stockQty,
                $sale,
                "{$notePrefix}: moved to new warehouse",
            );

            $changes[] = [
                'product_id' => $productId,
                'warehouse_id' => $newWarehouseId,
                'stock_delta' => $stockQty,
                'reason' => 'warehouse_change_issue',
            ];
        }

        return $changes;
    }

    /**
     * @param  array<string, mixed>  $line
     */
    protected function createSaleItem(Sale $sale, Product $product, array $line, int $lineNumber): SaleItem
    {
        $unitId = $this->unitService->resolveLineUnitId(
            $product,
            isset($line['unit_id']) ? (int) $line['unit_id'] : null,
        );

        return SaleItem::query()->create([
            'sale_id' => $sale->id,
            'line_number' => $lineNumber,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'unit_id' => $unitId,
            'quantity' => $line['quantity'],
            'unit_price' => $line['unit_price'],
            'discount_amount' => $line['discount_amount'] ?? 0,
            'line_total' => $this->calculateLineTotal($line),
            'cost_price' => $this->unitService->costPricePerUnit($product, $unitId),
            'description' => $line['description'] ?? null,
            'created_by' => Auth::id(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $line
     */
    protected function lineStockQuantity(Product $product, array $line): float
    {
        return $this->unitService->toStockQuantity(
            $product,
            (float) $line['quantity'],
            isset($line['unit_id']) ? (int) $line['unit_id'] : null,
        );
    }

    protected function itemStockQuantity(Product $product, SaleItem $item): float
    {
        return $this->unitService->toStockQuantityFromUnit(
            $product,
            (float) $item->quantity,
            (int) $item->unit_id,
        );
    }
}
