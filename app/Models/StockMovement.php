<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'warehouse_id',
        'type',
        'quantity',
        'quantity_before',
        'quantity_after',
        'reference_type',
        'reference_id',
        'notes',
        'user_id',
        'moved_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'decimal:3',
            'quantity_before' => 'decimal:3',
            'quantity_after' => 'decimal:3',
            'moved_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function getDirectionAttribute(): string
    {
        return $this->type->direction();
    }

    public function getReferenceCategoryAttribute(): string
    {
        return $this->type->referenceCategory();
    }

    public function getReferenceLabelAttribute(): string
    {
        $reference = $this->reference;

        if ($reference === null) {
            return $this->type === StockMovementType::Adjustment ? 'Manual' : '—';
        }

        if ($reference instanceof \App\Models\Sale) {
            return $reference->sale_number ?? "Sale #{$reference->id}";
        }

        if ($reference instanceof \App\Models\Purchase) {
            return $reference->invoice_no ?? "Purchase #{$reference->id}";
        }

        if ($reference instanceof \App\Models\SaleReturn) {
            return $reference->number ?? "Return #{$reference->id}";
        }

        return class_basename($this->reference_type)." #{$this->reference_id}";
    }

    #[Scope]
    protected function ofType(Builder $query, StockMovementType $type): void
    {
        $query->where('type', $type);
    }
}
