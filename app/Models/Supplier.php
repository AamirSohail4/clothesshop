<?php

namespace App\Models;

use App\Enums\PartyType;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'company_name',
        'address',
        'opening_balance',
        'balance',
        'status',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function supplierPayments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(SupplierLedger::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' || $this->is_active;
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where(function (Builder $inner) {
            $inner->where('status', 'active')
                ->orWhere(fn (Builder $q) => $q->whereNull('status')->where('is_active', true));
        });
    }
}
