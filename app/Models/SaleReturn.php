<?php

namespace App\Models;

use App\Enums\RefundType;
use App\Enums\SaleReturnStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleReturn extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
        'sale_id',
        'customer_id',
        'warehouse_id',
        'return_date',
        'status',
        'subtotal',
        'total',
        'refund_type',
        'reason',
        'notes',
        'created_by',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'return_date' => 'date',
            'status' => SaleReturnStatus::class,
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'refund_type' => RefundType::class,
            'confirmed_at' => 'datetime',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SaleReturnLine::class);
    }
}
