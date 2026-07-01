<?php

namespace App\Models;

use App\Enums\EntryType;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class LedgerEntry extends Model
{
    protected $fillable = [
        'journal_transaction_id',
        'account_id',
        'type',
        'amount',
        'reference_type',
        'reference_id',
        'description',
        'entry_date',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => EntryType::class,
            'amount' => 'decimal:2',
            'entry_date' => 'date',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function journalTransaction(): BelongsTo
    {
        return $this->belongsTo(JournalTransaction::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    #[Scope]
    protected function debit(Builder $query): void
    {
        $query->where('type', EntryType::Debit);
    }

    #[Scope]
    protected function credit(Builder $query): void
    {
        $query->where('type', EntryType::Credit);
    }

    public function getReferenceLabelAttribute(): string
    {
        $reference = $this->reference;

        if ($reference instanceof Sale) {
            return $reference->sale_number ?? "Sale #{$reference->id}";
        }

        if ($reference instanceof Purchase) {
            return $reference->invoice_no ?? "Purchase #{$reference->id}";
        }

        if ($reference instanceof Expense) {
            return "Expense #{$reference->id}";
        }

        if ($reference instanceof SaleReturn) {
            return $reference->number ?? "Return #{$reference->id}";
        }

        if ($reference instanceof SupplierPayment) {
            return $reference->purchase?->invoice_no ?? "Payment #{$reference->id}";
        }

        if ($reference instanceof Payment) {
            return $reference->number ?? "Payment #{$reference->id}";
        }

        return class_basename($this->reference_type)." #{$this->reference_id}";
    }
}
