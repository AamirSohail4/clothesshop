<?php

namespace App\Models;

use App\Enums\PartyType;
use App\Enums\PaymentMode;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
        'party_type',
        'party_id',
        'amount',
        'mode',
        'payment_date',
        'reference_type',
        'reference_id',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'party_type' => PartyType::class,
            'amount' => 'decimal:2',
            'mode' => PaymentMode::class,
            'payment_date' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'party_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'party_id');
    }

    #[Scope]
    protected function forCustomer(Builder $query): void
    {
        $query->where('party_type', PartyType::Customer);
    }

    #[Scope]
    protected function forSupplier(Builder $query): void
    {
        $query->where('party_type', PartyType::Supplier);
    }

    #[Scope]
    protected function forParty(Builder $query, PartyType $partyType, int $partyId): void
    {
        $query->where('party_type', $partyType)->where('party_id', $partyId);
    }
}
