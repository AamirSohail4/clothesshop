<?php

namespace App\Services\Purchases;

use App\Enums\PurchaseStatus;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\SupplierPayment;
use App\Services\LedgerService;
use App\Services\ProductUnitService;
use App\Services\StockService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PurchaseService
{
    public function __construct(
        protected StockService $stockService,
        protected LedgerService $ledgerService,
        protected PurchasePaymentService $paymentService,
        protected ProductUnitService $unitService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function storePurchase(array $data): Purchase
    {
        return DB::transaction(function () use ($data) {
            $lines = $data['lines'];
            unset($data['lines']);

            $totalAmount = $this->calculateLinesSubtotal($lines);
            $normalized = $this->paymentService->normalizeAmounts(
                (float) ($data['paid_amount'] ?? 0),
                $totalAmount,
            );

            $purchase = Purchase::query()->create([
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'purchase_date' => $data['purchase_date'],
                'status' => PurchaseStatus::Confirmed,
                'total_amount' => $totalAmount,
                'paid_amount' => $normalized['paid_amount'],
                'remaining_amount' => $normalized['remaining_amount'],
                'payment_status' => $normalized['payment_status'],
                'payment_method' => $data['payment_method'] ?? 'cash',
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $warehouse = $purchase->warehouse()->firstOrFail();

            foreach ($lines as $line) {
                $product = Product::query()->with(['unit', 'saleUnit'])->findOrFail($line['product_id']);
                $unitId = (int) ($line['unit_id'] ?? $product->unit_id);
                $stockQty = $this->unitService->toStockQuantityFromUnit($product, (float) $line['quantity'], $unitId);
                $subtotal = $this->calculateLineSubtotal($line);

                PurchaseItem::query()->create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'quantity' => $line['quantity'],
                    'unit_id' => $unitId,
                    'unit_price' => $line['unit_price'],
                    'subtotal' => $subtotal,
                ]);

                $this->updateProductPricing($product, $line, $unitId);

                $this->stockService->increase(
                    $product,
                    $warehouse,
                    $stockQty,
                    StockMovementType::PurchaseIn,
                    $purchase,
                    "Purchase {$purchase->invoice_no}",
                );
            }

            if ($normalized['paid_amount'] > 0) {
                $this->recordSupplierPayment(
                    $purchase,
                    $normalized['paid_amount'],
                    $data['payment_method'] ?? 'cash',
                    $data['payment_remarks'] ?? null,
                    $data['payment_reference'] ?? null,
                );
            }

            $this->ledgerService->recordSupplierPurchase($purchase);

            return $purchase->fresh(['items.product', 'items.unit', 'supplier', 'warehouse', 'supplierPayments']);
        });
    }

    public function voidPurchase(Purchase $purchase): Purchase
    {
        return DB::transaction(function () use ($purchase) {
            $purchase = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);

            if ($purchase->status === PurchaseStatus::Cancelled) {
                throw new InvalidArgumentException(__('purchases.already_voided'));
            }

            $purchase->load(['items.product.unit', 'items.product.saleUnit', 'items.unit', 'warehouse', 'supplierPayments']);

            $stockLines = $purchase->items->map(function (PurchaseItem $item) {
                $product = $item->product;
                $unitId = (int) ($item->unit_id ?: $product->unit_id);

                return [
                    'product_id' => $item->product_id,
                    'quantity' => $this->unitService->toStockQuantityFromUnit(
                        $product,
                        (float) $item->quantity,
                        $unitId,
                    ),
                ];
            })->all();

            $stockErrors = $this->stockService->validateStockUnitLines(
                $stockLines,
                (int) $purchase->warehouse_id,
            );

            if ($stockErrors !== []) {
                throw new InvalidArgumentException(
                    __('purchases.cannot_void_stock_sold', ['details' => implode(' ', $stockErrors)])
                );
            }

            foreach ($purchase->items as $item) {
                $product = Product::query()->with(['unit', 'saleUnit'])->findOrFail($item->product_id);
                $unitId = (int) ($item->unit_id ?: $product->unit_id);
                $stockQty = $this->unitService->toStockQuantityFromUnit($product, (float) $item->quantity, $unitId);

                $this->stockService->decrease(
                    $product,
                    $purchase->warehouse,
                    $stockQty,
                    StockMovementType::PurchaseVoid,
                    $purchase,
                    "Void purchase {$purchase->invoice_no}",
                );
            }

            $this->ledgerService->reverseSupplierPurchase($purchase);

            $purchase->update([
                'status' => PurchaseStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            return $purchase->fresh(['items.product', 'items.unit', 'supplier', 'warehouse', 'supplierPayments']);
        });
    }

    public function recordSupplierPayment(
        Purchase $purchase,
        float $amount,
        string $paymentMethod,
        ?string $remarks = null,
        ?string $referenceNo = null,
    ): SupplierPayment {
        return DB::transaction(function () use ($purchase, $amount, $paymentMethod, $remarks, $referenceNo) {
            if ($amount <= 0) {
                throw new InvalidArgumentException('Payment amount must be greater than zero.');
            }

            $payment = SupplierPayment::query()->create([
                'supplier_id' => $purchase->supplier_id,
                'purchase_id' => $purchase->id,
                'amount' => round($amount, 2),
                'payment_method' => $paymentMethod,
                'reference_no' => $referenceNo,
                'payment_date' => $purchase->purchase_date,
                'remarks' => $remarks,
                'created_by' => Auth::id(),
            ]);

            $this->ledgerService->recordSupplierPaymentEntry($payment);

            return $payment;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    protected function calculateLinesSubtotal(array $lines): float
    {
        $total = 0.0;

        foreach ($lines as $line) {
            $total += $this->calculateLineSubtotal($line);
        }

        return round(max(0, $total), 2);
    }

    /**
     * @param  array<string, mixed>  $line
     */
    protected function calculateLineSubtotal(array $line): float
    {
        return round((float) $line['quantity'] * (float) $line['unit_price'], 2);
    }

    /**
     * @param  array<string, mixed>  $line
     */
    protected function updateProductPricing(Product $product, array $line, int $unitId): void
    {
        $saleUnitPrice = isset($line['sale_unit_price']) && $line['sale_unit_price'] !== ''
            ? (float) $line['sale_unit_price']
            : null;

        $product->update(
            $this->unitService->pricingFromPurchaseLine(
                $product,
                (float) $line['unit_price'],
                $saleUnitPrice,
                $unitId,
            )
        );
    }
}
