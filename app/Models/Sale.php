<?php

namespace App\Models;

use App\Enums\PaymentMode;
use App\Enums\SaleReturnStatus;
use App\Enums\SaleStatus;
use App\Enums\UserRole;
use App\Services\Sales\SaleInvoiceNumberService;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Sale extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [
        'sale_number',
    ];

    protected $fillable = [
        'uuid',
        'customer_id',
        'warehouse_id',
        'sale_date',
        'due_date',
        'status',
        'payment_status',
        'payment_mode',
        'currency',
        'exchange_rate',
        'subtotal',
        'discount_amount',
        'discount_percent',
        'tax_amount',
        'tax_percent',
        'shipping_amount',
        'loading_charges',
        'transport_charges',
        'grand_total',
        'paid_amount',
        'balance_due',
        'customer_reference',
        'confirmed_at',
        'cancelled_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'due_date' => 'date',
            'status' => SaleStatus::class,
            'payment_mode' => PaymentMode::class,
            'exchange_rate' => 'decimal:6',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'discount_percent' => 'decimal:4',
            'tax_amount' => 'decimal:2',
            'tax_percent' => 'decimal:4',
            'shipping_amount' => 'decimal:2',
            'loading_charges' => 'decimal:2',
            'transport_charges' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Sale $sale) {
            if (empty($sale->sale_number)) {
                $sale->sale_number = app(SaleInvoiceNumberService::class)->generate($sale->sale_date);
            }

            if (empty($sale->uuid)) {
                $sale->uuid = (string) Str::uuid();
            }
        });

        static::updating(function (Sale $sale) {
            if ($sale->isDirty('sale_number')) {
                $sale->sale_number = $sale->getOriginal('sale_number');
            }
        });
    }

    public function getNumberAttribute(): ?string
    {
        return $this->sale_number;
    }

    public function getTotalAttribute(): float
    {
        return (float) ($this->attributes['grand_total'] ?? $this->attributes['total'] ?? 0);
    }

    public function getDiscountAttribute(): float
    {
        return (float) ($this->attributes['discount_amount'] ?? $this->attributes['discount'] ?? 0);
    }

    public function getTaxAttribute(): float
    {
        return (float) ($this->attributes['tax_amount'] ?? $this->attributes['tax'] ?? 0);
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

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class, 'sale_id');
    }

    public function lines(): HasMany
    {
        return $this->items();
    }

    public function saleNotes(): HasMany
    {
        return $this->hasMany(SaleNote::class, 'sale_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(SaleStatusHistory::class, 'sale_id');
    }

    public function deliveryChallans(): HasMany
    {
        return $this->hasMany(DeliveryChallan::class);
    }

    public function salePayments(): HasMany
    {
        return $this->hasMany(SalePayment::class, 'sale_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(SaleAuditLog::class, 'sale_id');
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'reference');
    }

    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }

    public function saleReturns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }

    public function hasConfirmedReturns(): bool
    {
        return $this->saleReturns()
            ->where('status', SaleReturnStatus::Confirmed)
            ->exists();
    }

    #[Scope]
    protected function searchInvoice(Builder $query, ?string $term): void
    {
        if ($term === null || $term === '') {
            return;
        }

        $query->where('sale_number', 'like', '%'.trim($term).'%');
    }

    #[Scope]
    protected function draft(Builder $query): void
    {
        $query->where('status', SaleStatus::Draft);
    }

    #[Scope]
    protected function confirmed(Builder $query): void
    {
        $query->where('status', SaleStatus::Confirmed);
    }

    #[Scope]
    protected function status(Builder $query, SaleStatus $status): void
    {
        $query->where('status', $status);
    }
}
