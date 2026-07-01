<?php

namespace App\Services\Sales;

use App\Enums\PartyType;
use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SalePayment;
use Illuminate\Support\Carbon;

class CustomerCreditService
{
    public function __construct(
        protected WalkInCustomerService $walkInCustomerService,
    ) {}

    public function isWalkIn(Customer $customer): bool
    {
        return $customer->phone === WalkInCustomerService::PHONE;
    }

    public function advanceCredit(Customer $customer): float
    {
        return round(max(0, -((float) $customer->balance)), 2);
    }

    /**
     * Lightweight payload for typeahead search (no extra queries).
     *
     * @return array<string, mixed>
     */
    public function searchPayload(Customer $customer): array
    {
        if ($this->isWalkIn($customer)) {
            return $this->walkInProfile($customer);
        }

        $outstandingBalance = round((float) $customer->balance, 2);
        $advanceCredit = $this->advanceCredit($customer);

        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone ?? '',
            'address' => $customer->address ?? '',
            'is_walk_in' => false,
            'outstanding_balance' => $outstandingBalance,
            'balance' => $outstandingBalance,
            'advance_credit' => $advanceCredit,
            'has_advance_credit' => $advanceCredit > 0,
            'credit_limit' => round((float) $customer->credit_limit, 2),
            'has_unpaid_balance' => $outstandingBalance > 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function profile(Customer $customer): array
    {
        $customer->refresh();

        if ($this->isWalkIn($customer)) {
            return $this->walkInProfile($customer);
        }

        $outstandingBalance = round((float) $customer->balance, 2);
        $advanceCredit = $this->advanceCredit($customer);

        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone ?? '',
            'address' => $customer->address ?? '',
            'is_walk_in' => false,
            'outstanding_balance' => $outstandingBalance,
            'balance' => $outstandingBalance,
            'advance_credit' => $advanceCredit,
            'has_advance_credit' => $advanceCredit > 0,
            'credit_limit' => round((float) $customer->credit_limit, 2),
            'has_unpaid_balance' => $outstandingBalance > 0,
            'last_payment_date' => $this->lastPaymentDate($customer)?->format('Y-m-d'),
            'last_payment_date_formatted' => $this->formatDate($this->lastPaymentDate($customer)),
            'last_purchase_date' => $this->lastPurchaseDate($customer)?->format('Y-m-d'),
            'last_purchase_date_formatted' => $this->formatDate($this->lastPurchaseDate($customer)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function walkInProfile(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => '',
            'address' => '',
            'is_walk_in' => true,
            'outstanding_balance' => 0,
            'balance' => 0,
            'credit_limit' => 0,
            'has_unpaid_balance' => false,
            'last_payment_date' => null,
            'last_payment_date_formatted' => '—',
            'last_purchase_date' => null,
            'last_purchase_date_formatted' => '—',
        ];
    }

    protected function lastPaymentDate(Customer $customer): ?Carbon
    {
        $salePaymentDate = SalePayment::query()
            ->whereHas('sale', fn ($query) => $query
                ->where('customer_id', $customer->id)
                ->where('status', '!=', SaleStatus::Cancelled->value))
            ->max('payment_date');

        $ledgerPaymentDate = Payment::query()
            ->where('party_type', PartyType::Customer)
            ->where('party_id', $customer->id)
            ->max('payment_date');

        return collect([$salePaymentDate, $ledgerPaymentDate])
            ->filter()
            ->map(fn ($date) => Carbon::parse($date))
            ->sortDesc()
            ->first();
    }

    protected function lastPurchaseDate(Customer $customer): ?Carbon
    {
        $saleDate = Sale::query()
            ->where('customer_id', $customer->id)
            ->where('status', '!=', SaleStatus::Cancelled->value)
            ->max('sale_date');

        return $saleDate ? Carbon::parse($saleDate) : null;
    }

    protected function formatDate(?Carbon $date): string
    {
        return $date?->format('d M Y') ?? '—';
    }
}
