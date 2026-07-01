<?php

namespace App\Models;

use App\Enums\EntryType;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'opening_balance',
        'current_balance',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'type' => \App\Enums\AccountType::class,
            'opening_balance' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'is_system' => 'boolean',
        ];
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    #[Scope]
    protected function system(Builder $query): void
    {
        $query->where('is_system', true);
    }

    public function applyEntry(EntryType $entryType, float $amount): void
    {
        $amount = round($amount, 2);
        $account = static::query()->lockForUpdate()->findOrFail($this->id);
        $increases = $account->type->normalBalanceIsDebit()
            ? $entryType === EntryType::Debit
            : $entryType === EntryType::Credit;

        $delta = $increases ? $amount : -$amount;

        $newBalance = round((float) $account->current_balance + $delta, 2);

        $account->update(['current_balance' => $newBalance]);
        $this->current_balance = $newBalance;
    }
}
