<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_category_id',
        'unit_id',
        'sale_unit_id',
        'sale_unit_factor',
        'name',
        'sku',
        'barcode',
        'brand',
        'color',
        'size',
        'description',
        'purchase_price',
        'sale_price',
        'sale_unit_price',
        'min_stock',
        'current_stock',
        'image',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'sale_unit_price' => 'decimal:2',
            'sale_unit_factor' => 'decimal:4',
            'min_stock' => 'decimal:3',
            'current_stock' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function imageUrl(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return asset('storage/'.$this->image);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function saleUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'sale_unit_id');
    }

    public function unitConversions(): HasMany
    {
        return $this->hasMany(ProductUnitConversion::class);
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function saleLines(): HasMany
    {
        return $this->hasMany(SaleLine::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function purchaseLines(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function deliveryChallanLines(): HasMany
    {
        return $this->hasMany(DeliveryChallanLine::class);
    }

    public function stockAdjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class);
    }

    public function isInUse(): bool
    {
        return $this->saleItems()->exists()
            || $this->purchaseLines()->exists()
            || SaleReturnLine::query()->where('product_id', $this->id)->exists()
            || QuotationLine::query()->where('product_id', $this->id)->exists()
            || $this->deliveryChallanLines()->exists();
    }

    public function getMinStockLevelAttribute(): float
    {
        return (float) $this->min_stock;
    }

    public function getUnitTypeAttribute(): string
    {
        return $this->unit?->abbreviation ?? '—';
    }

    public function stockStatus(?float $quantity = null): string
    {
        $qty = $quantity ?? (float) $this->current_stock;
        $min = (float) $this->min_stock;

        if ($qty <= 0) {
            return 'out';
        }

        if ($min > 0 && $qty <= $min) {
            return 'low';
        }

        return 'ok';
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    #[Scope]
    protected function lowStock(Builder $query): void
    {
        $query->whereHas('stockLevels', function (Builder $q) {
            $q->whereColumn('stock_levels.quantity', '<', 'products.min_stock');
        });
    }
}
