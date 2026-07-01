<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductUnitConversion;
use App\Models\Unit;
use InvalidArgumentException;

class ProductUnitService
{
    public function loadUnits(Product $product): Product
    {
        return $product->loadMissing(['unit', 'saleUnit', 'unitConversions.unit']);
    }

    public function usesAlternateSaleUnit(Product $product): bool
    {
        return $this->hasUnitConversions($product);
    }

    public function hasUnitConversions(Product $product): bool
    {
        $this->loadUnits($product);

        if ($product->unitConversions->isNotEmpty()) {
            return true;
        }

        return $this->legacyUsesAlternateSaleUnit($product);
    }

    public function saleUnitFactor(Product $product): float
    {
        if (! $this->legacyUsesAlternateSaleUnit($product)) {
            return 1.0;
        }

        return max((float) $product->sale_unit_factor, 1.0);
    }

    public function effectiveSaleUnitId(Product $product): int
    {
        return $this->defaultLineUnitId($product);
    }

    public function resolveLineUnitId(Product $product, ?int $unitId): int
    {
        if ($unitId && $this->isAllowedUnit($product, $unitId)) {
            return $unitId;
        }

        return $this->defaultLineUnitId($product);
    }

    public function defaultLineUnitId(Product $product): int
    {
        if ($this->legacyUsesAlternateSaleUnit($product)) {
            return (int) $product->sale_unit_id;
        }

        return (int) $product->unit_id;
    }

    /**
     * @return list<int>
     */
    public function allowedUnitIds(Product $product): array
    {
        $this->loadUnits($product);

        $ids = [(int) $product->unit_id];

        foreach ($product->unitConversions as $conversion) {
            $ids[] = (int) $conversion->unit_id;
        }

        if ($this->legacyUsesAlternateSaleUnit($product)) {
            $ids[] = (int) $product->sale_unit_id;
        }

        return array_values(array_unique($ids));
    }

    public function allowedPurchaseUnitIds(Product $product): array
    {
        return $this->allowedUnitIds($product);
    }

    public function isAllowedPurchaseUnit(Product $product, int $unitId): bool
    {
        return $this->isAllowedUnit($product, $unitId);
    }

    public function isAllowedUnit(Product $product, int $unitId): bool
    {
        return in_array($unitId, $this->allowedUnitIds($product), true);
    }

    /**
     * @return list<array{id: int, abbreviation: string, is_stock_unit: bool, units_per_stock: float, sale_price: float|null, purchase_price: float}>
     */
    public function allowedUnits(Product $product): array
    {
        $this->loadUnits($product);

        $units = [];

        if ($product->unit) {
            $stockUnitId = (int) $product->unit_id;
            $units[] = [
                'id' => $stockUnitId,
                'abbreviation' => $product->unit->abbreviation,
                'is_stock_unit' => true,
                'units_per_stock' => 1.0,
                'sale_price' => (float) $product->sale_price,
                'purchase_price' => $this->purchasePricePerUnit($product, $stockUnitId),
            ];
        }

        foreach ($product->unitConversions as $conversion) {
            $conversionUnitId = (int) $conversion->unit_id;
            $units[] = [
                'id' => $conversionUnitId,
                'abbreviation' => $conversion->unit?->abbreviation ?? '—',
                'is_stock_unit' => false,
                'units_per_stock' => (float) $conversion->units_per_stock,
                'sale_price' => $conversion->sale_price !== null
                    ? (float) $conversion->sale_price
                    : $this->salePricePerUnit($product, $conversionUnitId),
                'purchase_price' => $this->purchasePricePerUnit($product, $conversionUnitId),
            ];
        }

        if ($this->legacyUsesAlternateSaleUnit($product) && $product->saleUnit) {
            $legacyId = (int) $product->sale_unit_id;

            if (! collect($units)->contains(fn (array $unit) => $unit['id'] === $legacyId)) {
                $units[] = [
                    'id' => $legacyId,
                    'abbreviation' => $product->saleUnit->abbreviation,
                    'is_stock_unit' => false,
                    'units_per_stock' => $this->saleUnitFactor($product),
                    'sale_price' => $product->sale_unit_price !== null
                        ? (float) $product->sale_unit_price
                        : $this->salePricePerUnit($product, $legacyId),
                    'purchase_price' => $this->purchasePricePerUnit($product, $legacyId),
                ];
            }
        }

        return $units;
    }

    public function allowedPurchaseUnits(Product $product): array
    {
        return collect($this->allowedUnits($product))
            ->map(fn (array $unit) => [
                'id' => $unit['id'],
                'abbreviation' => $unit['abbreviation'],
                'is_stock_unit' => $unit['is_stock_unit'],
                'units_per_stock' => $unit['units_per_stock'],
                'purchase_price' => $unit['purchase_price'],
                'sale_price' => $unit['sale_price'],
            ])
            ->values()
            ->all();
    }

    public function defaultPurchaseUnitId(Product $product): int
    {
        return (int) $product->unit_id;
    }

    public function unitsPerStock(Product $product, int $unitId): float
    {
        if ((int) $product->unit_id === $unitId) {
            return 1.0;
        }

        $conversion = $this->findConversion($product, $unitId);

        if ($conversion) {
            return max((float) $conversion->units_per_stock, 0.000001);
        }

        if ($this->legacyUsesAlternateSaleUnit($product) && (int) $product->sale_unit_id === $unitId) {
            return $this->saleUnitFactor($product);
        }

        throw new InvalidArgumentException('Unit is not allowed for this product.');
    }

    public function stockUnitAbbreviation(Product $product): string
    {
        return $product->unit?->abbreviation ?? '—';
    }

    public function saleUnitAbbreviation(Product $product, ?int $unitId = null): string
    {
        $unitId ??= $this->effectiveSaleUnitId($product);

        return $this->unitAbbreviation($product, $unitId);
    }

    public function unitAbbreviation(Product $product, int $unitId): string
    {
        if ((int) $product->unit_id === $unitId) {
            return $this->stockUnitAbbreviation($product);
        }

        $conversion = $this->findConversion($product, $unitId);

        if ($conversion?->unit) {
            return $conversion->unit->abbreviation;
        }

        if ($this->legacyUsesAlternateSaleUnit($product) && (int) $product->sale_unit_id === $unitId) {
            return $product->saleUnit?->abbreviation ?? $this->stockUnitAbbreviation($product);
        }

        return Unit::query()->whereKey($unitId)->value('abbreviation') ?? '—';
    }

  /**
     * Convert a quantity entered on the sale form into stock-unit quantity.
     */
    public function toStockQuantity(Product $product, float $saleQuantity, ?int $unitId = null): float
    {
        return $this->toStockQuantityFromUnit(
            $product,
            $saleQuantity,
            $this->resolveLineUnitId($product, $unitId),
        );
    }

    /**
     * Convert a quantity entered in a specific unit into stock-unit quantity.
     */
    public function toStockQuantityFromUnit(Product $product, float $quantity, int $unitId): float
    {
        if (! $this->isAllowedUnit($product, $unitId)) {
            throw new InvalidArgumentException('Unit is not allowed for this product.');
        }

        return round($quantity / $this->unitsPerStock($product, $unitId), 6);
    }

    /**
     * Convert stock on hand into a target unit quantity for display.
     */
    public function fromStockQuantityToUnit(Product $product, float $stockQuantity, int $unitId): float
    {
        if (! $this->isAllowedUnit($product, $unitId)) {
            throw new InvalidArgumentException('Unit is not allowed for this product.');
        }

        return round($stockQuantity * $this->unitsPerStock($product, $unitId), 3);
    }

    /**
     * Convert stock on hand into sale-unit quantity for display.
     */
    public function toSaleQuantity(Product $product, float $stockQuantity, ?int $unitId = null): float
    {
        return $this->fromStockQuantityToUnit(
            $product,
            $stockQuantity,
            $this->resolveLineUnitId($product, $unitId),
        );
    }

    public function normalizePurchasePricePerStockUnit(Product $product, float $unitPrice, int $unitId): float
    {
        return round($unitPrice * $this->unitsPerStock($product, $unitId), 2);
    }

    public function purchasePricePerUnit(Product $product, int $unitId): float
    {
        $stockPrice = (float) $product->purchase_price;

        return round($stockPrice / $this->unitsPerStock($product, $unitId), 2);
    }

    public function salePricePerSaleUnit(Product $product, ?int $unitId = null): float
    {
        return $this->salePricePerUnit($product, $this->resolveLineUnitId($product, $unitId));
    }

    public function salePricePerUnit(Product $product, int $unitId): float
    {
        if ((int) $product->unit_id === $unitId) {
            return (float) $product->sale_price;
        }

        $conversion = $this->findConversion($product, $unitId);

        if ($conversion?->sale_price !== null) {
            return (float) $conversion->sale_price;
        }

        if ($this->legacyUsesAlternateSaleUnit($product)
            && (int) $product->sale_unit_id === $unitId
            && $product->sale_unit_price !== null) {
            return (float) $product->sale_unit_price;
        }

        return round((float) $product->sale_price / $this->unitsPerStock($product, $unitId), 2);
    }

    /**
     * @return array{purchase_price: float, sale_price: float, sale_unit_price: float|null}
     */
    public function pricingFromPurchaseLine(
        Product $product,
        float $purchaseUnitPrice,
        ?float $saleUnitPrice,
        ?int $unitId = null,
    ): array {
        $unitId ??= (int) $product->unit_id;

        $pricing = [
            'purchase_price' => $this->normalizePurchasePricePerStockUnit($product, $purchaseUnitPrice, $unitId),
            'sale_price' => (float) $product->sale_price,
            'sale_unit_price' => null,
        ];

        if ($saleUnitPrice === null || $saleUnitPrice <= 0) {
            return $pricing;
        }

        $saleUnitPrice = round($saleUnitPrice, 2);
        $conversion = $this->findConversion($product, $unitId);

        if ($conversion) {
            $conversion->sale_price = $saleUnitPrice;
            $pricing['sale_unit_price'] = $saleUnitPrice;
        } elseif ((int) $product->unit_id !== $unitId) {
            $pricing['sale_unit_price'] = $saleUnitPrice;
        } else {
            $pricing['sale_price'] = $saleUnitPrice;
        }

        return $pricing;
    }

    public function costPricePerSaleUnit(Product $product, ?int $unitId = null): float
    {
        return $this->costPricePerUnit($product, $this->resolveLineUnitId($product, $unitId));
    }

    public function costPricePerUnit(Product $product, int $unitId): float
    {
        return round((float) $product->purchase_price / $this->unitsPerStock($product, $unitId), 2);
    }

    public function formatStockAvailability(Product $product, float $stockQuantity): string
    {
        if (! $this->hasUnitConversions($product)) {
            return number_format($stockQuantity, 3).' '.$this->stockUnitAbbreviation($product);
        }

        $primary = $this->allowedUnits($product)[0] ?? null;

        if (! $primary) {
            return number_format($stockQuantity, 3);
        }

        $displayQty = $this->fromStockQuantityToUnit($product, $stockQuantity, $primary['id']);

        return number_format($displayQty, 3).' '.$primary['abbreviation']
            .' ('.number_format($stockQuantity, 3).' '.$this->stockUnitAbbreviation($product).')';
    }

    public function formatPurchaseLineQuantity(Product $product, float $quantity, int $unitId): string
    {
        $abbreviation = $this->unitAbbreviation($product, $unitId);
        $formatted = number_format($quantity, 3).' '.$abbreviation;

        if ((int) $unitId !== (int) $product->unit_id) {
            $stockQty = $this->toStockQuantityFromUnit($product, $quantity, $unitId);

            return $formatted.' ('.number_format($stockQty, 3).' '.$this->stockUnitAbbreviation($product).')';
        }

        if ($this->hasUnitConversions($product)) {
            $alternate = collect($this->allowedUnits($product))->first(fn (array $unit) => ! $unit['is_stock_unit']);

            if ($alternate) {
                $altQty = $this->fromStockQuantityToUnit($product, $quantity, $alternate['id']);

                return $formatted.' ('.number_format($altQty, 3).' '.$alternate['abbreviation'].')';
            }
        }

        return $formatted;
    }

    /**
     * @param  list<array{unit_id: int, units_per_stock: float, sale_price?: float|null}>  $rows
     */
    public function syncConversions(Product $product, array $rows): void
    {
        $product->unitConversions()->delete();

        foreach ($rows as $row) {
            $unitId = (int) ($row['unit_id'] ?? 0);
            $unitsPerStock = (float) ($row['units_per_stock'] ?? 0);

            if ($unitId <= 0 || $unitId === (int) $product->unit_id || $unitsPerStock <= 0) {
                continue;
            }

            $product->unitConversions()->create([
                'unit_id' => $unitId,
                'units_per_stock' => $unitsPerStock,
                'sale_price' => isset($row['sale_price']) && $row['sale_price'] !== ''
                    ? round((float) $row['sale_price'], 2)
                    : null,
            ]);
        }

        $product->unsetRelation('unitConversions');
    }

    protected function legacyUsesAlternateSaleUnit(Product $product): bool
    {
        return $product->sale_unit_id !== null
            && (float) $product->sale_unit_factor > 1
            && $product->sale_unit_id !== $product->unit_id;
    }

    protected function findConversion(Product $product, int $unitId): ?ProductUnitConversion
    {
        $this->loadUnits($product);

        return $product->unitConversions->first(fn (ProductUnitConversion $conversion) => (int) $conversion->unit_id === $unitId);
    }
}
