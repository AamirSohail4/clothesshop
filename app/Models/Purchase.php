<?php

namespace App\Models;

use App\Enums\PurchaseStatus;
use App\Services\Purchases\PurchaseInvoiceNumberService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Purchase extends Model
{
    use HasFactory;

    protected $guarded = ['invoice_no'];

    protected $fillable = [
        'supplier_id',
        'warehouse_id',
        'invoice_no',
        'purchase_date',
        'total_amount',
        'paid_amount',
        'remaining_amount',
        'payment_status',
        'payment_method',
        'status',
        'notes',
        'created_by',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'status' => PurchaseStatus::class,
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isVoided(): bool
    {
        return $this->status === PurchaseStatus::Cancelled;
    }

    protected static function booted(): void
    {
        static::creating(function (Purchase $purchase) {
            if (empty($purchase->invoice_no)) {
                $purchase->invoice_no = app(PurchaseInvoiceNumberService::class)->generate($purchase->purchase_date);
            }
        });

        static::updating(function (Purchase $purchase) {
            if ($purchase->isDirty('invoice_no')) {
                $purchase->invoice_no = $purchase->getOriginal('invoice_no');
            }
        });
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function lines(): HasMany
    {
        return $this->items();
    }

    public function supplierPayments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }
}
