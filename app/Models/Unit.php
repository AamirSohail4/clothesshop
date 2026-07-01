<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'abbreviation',
    ];

    protected function casts(): array
    {
        return [];
    }

    public function stockProducts(): HasMany
    {
        return $this->hasMany(Product::class, 'unit_id');
    }

    public function saleUnitProducts(): HasMany
    {
        return $this->hasMany(Product::class, 'sale_unit_id');
    }

    public function isInUse(): bool
    {
        if ($this->stockProducts()->exists() || $this->saleUnitProducts()->exists()) {
            return true;
        }

        return PurchaseItem::query()->where('unit_id', $this->id)->exists()
            || SaleItem::query()->where('unit_id', $this->id)->exists()
            || SaleReturnLine::query()->where('unit_id', $this->id)->exists();
    }
}
