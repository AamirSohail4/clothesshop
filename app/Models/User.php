<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'created_by');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'created_by');
    }

    public function deliveryChallans(): HasMany
    {
        return $this->hasMany(DeliveryChallan::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'created_by');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class, 'created_by');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function hasFullAccess(): bool
    {
        return $this->role?->isShopOwner() ?? false;
    }

    public function canManageUsers(): bool
    {
        return $this->isAdmin();
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function canManageSales(): bool
    {
        return $this->hasFullAccess() || $this->hasRole(UserRole::Cashier);
    }

    public function canEditSales(): bool
    {
        return $this->hasFullAccess();
    }

    public function canDeleteSales(): bool
    {
        return $this->hasFullAccess();
    }

    public function canProcessSaleReturns(): bool
    {
        return $this->hasFullAccess() || $this->hasRole(UserRole::Cashier);
    }

    public function canManagePurchases(): bool
    {
        return $this->hasFullAccess() || $this->hasRole(UserRole::Warehouse);
    }

    public function canVoidPurchases(): bool
    {
        return $this->hasFullAccess();
    }

    public function canAdjustStock(): bool
    {
        return $this->hasFullAccess() || $this->hasRole(UserRole::Warehouse);
    }

    public function canManageExpenses(): bool
    {
        return $this->hasFullAccess();
    }

    public function canReceiveCustomerPayments(): bool
    {
        return $this->hasFullAccess() || $this->hasRole(UserRole::Cashier);
    }

    public function canManageSuppliers(): bool
    {
        return $this->hasFullAccess();
    }

    public function canCreateCustomers(): bool
    {
        return $this->hasFullAccess() || $this->hasRole(UserRole::Cashier);
    }

    public function canViewAccounting(): bool
    {
        return $this->hasFullAccess();
    }

    public function canViewFinancialReports(): bool
    {
        return $this->hasFullAccess();
    }
}
