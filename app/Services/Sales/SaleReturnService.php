<?php

namespace App\Services\Sales;

use App\Enums\RefundType;
use App\Enums\SaleReturnStatus;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnLine;
use App\Services\LedgerService;
use App\Services\ProductUnitService;
use App\Services\StockService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SaleReturnService
{
    public function __construct(
        protected SaleReturnNumberService $numberService,
        protected StockService $stockService,
        protected LedgerService $ledgerService,
        protected ProductUnitService $unitService,
    ) {}

    public function findReturnableSale(int $saleId): ?Sale
    {
        $sale = Sale::query()
            ->with(['items.product.unit', 'items.unit', 'customer', 'warehouse'])
            ->find($saleId);

        if (! $sale || ! $this->saleCanBeReturned($sale)) {
            return null;
        }

        return $sale;
    }

    public function saleCanBeReturned(Sale $sale): bool
    {
        return ! in_array($sale->status, [SaleStatus::Draft, SaleStatus::Cancelled], true);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function returnableLinesForSale(Sale $sale): Collection
    {
        $sale->loadMissing(['items.product.unit', 'items.unit']);

        $returnedByItem = $this->returnedQuantitiesForSale($sale->id);

        return $sale->items->map(function (SaleItem $item) use ($returnedByItem) {
            $soldQty = (float) $item->quantity;
            $returnedQty = (float) ($returnedByItem[$item->id] ?? 0);
            $returnableQty = max(0, round($soldQty - $returnedQty, 3));

            return [
                'sale_item_id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name ?? $item->product?->name,
                'product_sku' => $item->product_sku ?? $item->product?->sku,
                'unit' => $item->unitAbbreviation(),
                'sold_quantity' => $soldQty,
                'returned_quantity' => $returnedQty,
                'returnable_quantity' => $returnableQty,
                'unit_price' => (float) $item->unit_price,
            ];
        })->filter(fn (array $line) => $line['returnable_quantity'] > 0)->values();
    }

    /**
     * @return array<int, float>
     */
    public function returnedQuantitiesForSale(int $saleId): array
    {
        return SaleReturnLine::query()
            ->selectRaw('sale_item_id, SUM(quantity) as returned_qty')
            ->whereNotNull('sale_item_id')
            ->whereHas('saleReturn', function ($query) use ($saleId) {
                $query->where('sale_id', $saleId)
                    ->where('status', SaleReturnStatus::Confirmed);
            })
            ->groupBy('sale_item_id')
            ->pluck('returned_qty', 'sale_item_id')
            ->map(fn ($qty) => (float) $qty)
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function storeReturn(array $data): SaleReturn
    {
        return DB::transaction(function () use ($data) {
            $sale = Sale::query()
                ->lockForUpdate()
                ->with(['items.product.unit', 'items.unit', 'customer', 'warehouse'])
                ->find((int) $data['sale_id']);

            if (! $sale || ! $this->saleCanBeReturned($sale)) {
                throw new InvalidArgumentException('This sale cannot be returned.');
            }

            $refundType = RefundType::from($data['refund_type']);
            $lines = $this->normalizeLines($sale, $data['lines'] ?? []);

            if ($lines === []) {
                throw new InvalidArgumentException('Select at least one item to return.');
            }

            $subtotal = round(collect($lines)->sum('line_total'), 2);
            $total = $subtotal;

            $saleReturn = SaleReturn::query()->create([
                'number' => $this->numberService->generate($data['return_date']),
                'sale_id' => $sale->id,
                'customer_id' => $sale->customer_id,
                'warehouse_id' => $sale->warehouse_id,
                'return_date' => $data['return_date'],
                'status' => SaleReturnStatus::Confirmed,
                'subtotal' => $subtotal,
                'total' => $total,
                'refund_type' => RefundType::from($data['refund_type']),
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
                'confirmed_at' => now(),
            ]);

            $warehouse = $sale->warehouse;

            foreach ($lines as $line) {
                $product = Product::query()->with(['unit', 'saleUnit'])->findOrFail($line['product_id']);

                SaleReturnLine::query()->create([
                    'sale_return_id' => $saleReturn->id,
                    'sale_item_id' => $line['sale_item_id'],
                    'product_id' => $product->id,
                    'product_name' => $line['product_name'],
                    'product_sku' => $line['product_sku'],
                    'unit_id' => $line['unit_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'line_total' => $line['line_total'],
                ]);

                $this->stockService->increase(
                    $product,
                    $warehouse,
                    $this->unitService->toStockQuantity($product, (float) $line['quantity']),
                    StockMovementType::Return,
                    $saleReturn,
                    "Sale return {$saleReturn->number} for {$sale->sale_number}",
                );
            }

            $this->applySaleBalanceAdjustment($sale->fresh(), $total, $refundType);

            $this->ledgerService->recordCustomerSaleReturn($saleReturn->fresh(['sale']));

            return $saleReturn->fresh([
                'sale',
                'customer',
                'warehouse',
                'lines.product',
                'lines.unit',
                'creator',
            ]);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawLines
     * @return list<array<string, mixed>>
     */
    protected function normalizeLines(Sale $sale, array $rawLines): array
    {
        $returnable = $this->returnableLinesForSale($sale)->keyBy('sale_item_id');
        $normalized = [];

        foreach ($rawLines as $rawLine) {
            $saleItemId = (int) ($rawLine['sale_item_id'] ?? 0);
            $quantity = round((float) ($rawLine['quantity'] ?? 0), 3);

            if ($saleItemId <= 0 || $quantity <= 0) {
                continue;
            }

            $available = $returnable->get($saleItemId);

            if (! $available) {
                throw new InvalidArgumentException('One or more return lines are invalid for this sale.');
            }

            if ($quantity > (float) $available['returnable_quantity']) {
                throw new InvalidArgumentException(
                    "Return quantity for {$available['product_name']} exceeds returnable amount ({$available['returnable_quantity']})."
                );
            }

            $unitPrice = (float) $available['unit_price'];
            $saleItem = $sale->items->firstWhere('id', $saleItemId);

            $normalized[] = [
                'sale_item_id' => $saleItemId,
                'product_id' => (int) $available['product_id'],
                'product_name' => $available['product_name'],
                'product_sku' => $available['product_sku'],
                'unit_id' => $saleItem?->unit_id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => round($quantity * $unitPrice, 2),
            ];
        }

        return $normalized;
    }

    protected function applySaleBalanceAdjustment(Sale $sale, float $returnTotal, RefundType $refundType): void
    {
        $grandTotal = max(0, round((float) $sale->grand_total - $returnTotal, 2));
        $paidAmount = (float) $sale->paid_amount;

        if ($refundType === RefundType::Cash) {
            $paidAmount = max(0, round($paidAmount - min($returnTotal, $paidAmount), 2));
        }

        $balanceDue = max(0, round($grandTotal - $paidAmount, 2));

        $paymentStatus = match (true) {
            $balanceDue <= 0 && $paidAmount >= $grandTotal => 'paid',
            $paidAmount > 0 => 'partial',
            default => 'unpaid',
        };

        $sale->update([
            'grand_total' => $grandTotal,
            'paid_amount' => $paidAmount,
            'balance_due' => $balanceDue,
            'payment_status' => $paymentStatus,
        ]);
    }
}