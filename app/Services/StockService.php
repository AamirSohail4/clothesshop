<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class StockService
{
    public function __construct(
        protected ProductUnitService $unitService,
    ) {}

    public function getDefaultWarehouse(): Warehouse
    {
        $warehouse = Warehouse::query()->active()->default()->first();

        if (! $warehouse) {
            throw new RuntimeException('No default warehouse configured.');
        }

        return $warehouse;
    }

    public function getLevel(Product $product, Warehouse $warehouse): StockLevel
    {
        return StockLevel::query()->firstOrCreate(
            [
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
            ],
            ['quantity' => 0],
        );
    }

    public function getAvailableQuantity(int $productId, int $warehouseId): float
    {
        $quantity = StockLevel::query()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->value('quantity');

        return (float) ($quantity ?? 0);
    }

    /**
     * @param  list<int>  $productIds
     * @return array<int, float>
     */
    public function getAvailableQuantities(array $productIds, int $warehouseId): array
    {
        if ($productIds === []) {
            return [];
        }

        return StockLevel::query()
            ->where('warehouse_id', $warehouseId)
            ->whereIn('product_id', $productIds)
            ->pluck('quantity', 'product_id')
            ->map(fn ($quantity) => (float) $quantity)
            ->all();
    }

    /**
     * @param  array<int, array{product_id: int, quantity: float}>  $lines
     * @return list<string>
     */
    public function validateLinesAgainstStock(array $lines, int $warehouseId): array
    {
        $errors = [];
        $requestedByProduct = [];

        foreach ($lines as $index => $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $qty = (float) ($line['quantity'] ?? 0);

            if (! $productId) {
                continue;
            }

            $product = Product::query()->with(['unit', 'saleUnit', 'unitConversions.unit'])->find($productId);
            $unitId = isset($line['unit_id']) && $line['unit_id'] !== ''
                ? (int) $line['unit_id']
                : null;
            $stockQty = $product
                ? $this->unitService->toStockQuantity($product, $qty, $unitId)
                : $qty;

            $requestedByProduct[$productId] = ($requestedByProduct[$productId] ?? 0) + $stockQty;
        }

        foreach ($requestedByProduct as $productId => $requested) {
            $product = Product::query()->with(['unit', 'saleUnit'])->find($productId);

            if (! $product) {
                continue;
            }

            $available = $this->getAvailableQuantity($productId, $warehouseId);

            if ($available <= 0) {
                $errors[] = "{$product->name} is out of stock.";

                continue;
            }

            if ($requested > $available) {
                $errors[] = "Insufficient stock for {$product->name}. Available: {$this->unitService->formatStockAvailability($product, $available)}.";
            }
        }

        return $errors;
    }

    /**
     * Validate stock availability when quantities are already in stock units.
     *
     * @param  array<int, array{product_id: int, quantity: float}>  $lines
     * @return list<string>
     */
    public function validateStockUnitLines(array $lines, int $warehouseId): array
    {
        $errors = [];
        $requestedByProduct = [];

        foreach ($lines as $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $qty = (float) ($line['quantity'] ?? 0);

            if (! $productId) {
                continue;
            }

            $requestedByProduct[$productId] = ($requestedByProduct[$productId] ?? 0) + $qty;
        }

        foreach ($requestedByProduct as $productId => $requested) {
            $product = Product::query()->with(['unit', 'saleUnit'])->find($productId);

            if (! $product) {
                continue;
            }

            $available = $this->getAvailableQuantity($productId, $warehouseId);

            if ($available <= 0) {
                $errors[] = "{$product->name} is out of stock.";

                continue;
            }

            if ($requested > $available) {
                $errors[] = "Insufficient stock for {$product->name}. Available: {$this->unitService->formatStockAvailability($product, $available)}.";
            }
        }

        return $errors;
    }

    /**
     * Deduct stock for a sale line using a row lock to prevent overselling.
     */
    public function deductForSale(
        Product $product,
        Warehouse $warehouse,
        float $qty,
        Model $sale,
        ?string $notes = null,
    ): StockMovement {
        return $this->adjust(
            $product,
            $warehouse,
            abs($qty),
            StockMovementType::SaleOut,
            $sale,
            $notes ?? "Sale {$sale->getAttribute('sale_number')}",
            allowNegative: false,
            lockForUpdate: true,
        );
    }

    public function adjust(
        Product $product,
        Warehouse $warehouse,
        float $qty,
        StockMovementType $type,
        ?Model $reference = null,
        ?string $notes = null,
        bool $allowNegative = false,
        bool $lockForUpdate = false,
    ): StockMovement {
        $callback = function () use ($product, $warehouse, $qty, $type, $reference, $notes, $allowNegative, $lockForUpdate) {
            $level = $lockForUpdate
                ? $this->lockLevel($product, $warehouse)
                : $this->getLevel($product, $warehouse);

            $signedQty = $this->resolveSignedQuantity($qty, $type);
            $before = (float) $level->quantity;
            $after = round($before + $signedQty, 3);

            if (! $allowNegative && $after < 0) {
                throw new InvalidArgumentException(
                    "Insufficient stock for {$product->name} in {$warehouse->name}. Available: {$before}, requested: ".abs($signedQty)
                );
            }

            $level->update(['quantity' => $after]);

            $movement = StockMovement::query()->create([
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'type' => $type,
                'quantity' => abs($qty),
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'notes' => $notes,
                'user_id' => Auth::id(),
                'moved_at' => now(),
            ]);

            $this->syncProductCurrentStock($product->id);

            return $movement;
        };

        if (DB::transactionLevel() > 0) {
            return $callback();
        }

        return DB::transaction($callback);
    }

    public function increase(
        Product $product,
        Warehouse $warehouse,
        float $qty,
        StockMovementType $type,
        ?Model $reference = null,
        ?string $notes = null,
    ): StockMovement {
        return $this->adjust(
            $product,
            $warehouse,
            abs($qty),
            $type,
            $reference,
            $notes,
            lockForUpdate: DB::transactionLevel() > 0,
        );
    }

    public function decrease(
        Product $product,
        Warehouse $warehouse,
        float $qty,
        StockMovementType $type,
        ?Model $reference = null,
        ?string $notes = null,
        bool $allowNegative = false,
    ): StockMovement {
        return $this->adjust(
            $product,
            $warehouse,
            abs($qty),
            $type,
            $reference,
            $notes,
            $allowNegative,
            lockForUpdate: DB::transactionLevel() > 0,
        );
    }

    /**
     * Set stock to an absolute quantity (manual adjustment with audit log).
     */
    public function adjustToQuantity(
        Product $product,
        Warehouse $warehouse,
        float $newQuantity,
        string $reason,
    ): StockAdjustment {
        return DB::transaction(function () use ($product, $warehouse, $newQuantity, $reason) {
            $level = $this->lockLevel($product, $warehouse);
            $old = (float) $level->quantity;
            $newQuantity = round($newQuantity, 3);
            $difference = round($newQuantity - $old, 3);

            if ($difference === 0.0) {
                throw new InvalidArgumentException('New quantity matches current stock. No adjustment needed.');
            }

            if ($newQuantity < 0) {
                throw new InvalidArgumentException('Stock quantity cannot be negative.');
            }

            $movement = $this->adjust(
                $product,
                $warehouse,
                $difference,
                StockMovementType::Adjustment,
                notes: $reason,
                lockForUpdate: true,
            );

            return StockAdjustment::query()->create([
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'old_quantity' => $old,
                'new_quantity' => $newQuantity,
                'difference' => $difference,
                'reason' => $reason,
                'stock_movement_id' => $movement->id,
                'created_by' => Auth::id(),
            ]);
        });
    }

    public function syncProductCurrentStock(int $productId): void
    {
        $total = (float) StockLevel::query()
            ->where('product_id', $productId)
            ->sum('quantity');

        Product::query()
            ->whereKey($productId)
            ->update(['current_stock' => round($total, 3)]);
    }

    protected function lockLevel(Product $product, Warehouse $warehouse): StockLevel
    {
        $level = StockLevel::query()
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->lockForUpdate()
            ->first();

        if ($level) {
            return $level;
        }

        StockLevel::query()->create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 0,
        ]);

        return StockLevel::query()
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    protected function resolveSignedQuantity(float $qty, StockMovementType $type): float
    {
        return match ($type) {
            StockMovementType::PurchaseIn,
            StockMovementType::Return,
            StockMovementType::CancelReversal => abs($qty),
            StockMovementType::SaleOut,
            StockMovementType::PurchaseVoid => -abs($qty),
            StockMovementType::Adjustment => $qty,
        };
    }
}
