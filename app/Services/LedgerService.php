<?php

namespace App\Services;

use App\Enums\PartyType;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Supplier;
use App\Models\SupplierLedger;
use App\Models\SupplierPayment;
use App\Services\Accounting\AccountingService;
use App\Services\Sales\SalePaymentService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LedgerService
{
    public function __construct(
        protected AccountingService $accountingService,
    ) {}

    public function postEntry(
        PartyType $partyType,
        int $partyId,
        float $debit,
        float $credit,
        string $narration,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?Carbon $date = null,
    ): CustomerLedger|SupplierLedger {
        $debit = round(max(0, $debit), 2);
        $credit = round(max(0, $credit), 2);

        return DB::transaction(function () use ($partyType, $partyId, $debit, $credit, $narration, $referenceType, $referenceId, $date) {
            $party = match ($partyType) {
                PartyType::Customer => Customer::query()->lockForUpdate()->findOrFail($partyId),
                PartyType::Supplier => Supplier::query()->lockForUpdate()->findOrFail($partyId),
            };

            $currentBalance = (float) $party->balance;

            $balanceAfter = match ($partyType) {
                PartyType::Customer => round($currentBalance + $debit - $credit, 2),
                PartyType::Supplier => round($currentBalance + $credit - $debit, 2),
            };

            $payload = [
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $balanceAfter,
                'description' => $narration,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'entry_date' => $date ?? now(),
                'created_by' => Auth::id(),
            ];

            $entry = match ($partyType) {
                PartyType::Customer => CustomerLedger::query()->create([
                    'customer_id' => $partyId,
                    ...$payload,
                ]),
                PartyType::Supplier => SupplierLedger::query()->create([
                    'supplier_id' => $partyId,
                    ...$payload,
                ]),
            };

            $this->updatePartyBalance($partyType, $partyId, $balanceAfter);

            return $entry;
        });
    }

    public function getBalance(PartyType $partyType, int $partyId): float
    {
        return match ($partyType) {
            PartyType::Customer => (float) Customer::query()->findOrFail($partyId)->balance,
            PartyType::Supplier => (float) Supplier::query()->findOrFail($partyId)->balance,
        };
    }

    /**
     * @return list<CustomerLedger>
     */
    public function recordCustomerSale(Sale $sale): array
    {
        if (! $sale->customer_id) {
            return [];
        }

        if ($this->saleLedgerExists($sale)) {
            return [];
        }

        $grandTotal = round((float) $sale->grand_total, 2);
        $cashPaid = app(SalePaymentService::class)->cashPaidOnSale($sale);
        $entries = [];
        $invoiceNumber = $sale->sale_number;
        $entryDate = $sale->sale_date;

        if ($grandTotal > 0) {
            $entries[] = $this->postEntry(
                PartyType::Customer,
                $sale->customer_id,
                $grandTotal,
                0,
                "Sale {$invoiceNumber}",
                $sale->getMorphClass(),
                $sale->id,
                $entryDate,
            );
        }

        if ($cashPaid > 0) {
            $entries[] = $this->postEntry(
                PartyType::Customer,
                $sale->customer_id,
                0,
                $cashPaid,
                "Payment on Sale {$invoiceNumber}",
                $sale->getMorphClass(),
                $sale->id,
                $entryDate,
            );
        }

        $this->accountingService->recordSale($sale);

        return $entries;
    }

    public function recordCustomerSaleReturn(SaleReturn $saleReturn): ?CustomerLedger
    {
        $saleReturn->loadMissing(['sale', 'customer']);

        $total = round((float) $saleReturn->total, 2);

        if ($total <= 0) {
            return null;
        }

        $this->accountingService->recordSaleReturn($saleReturn);

        if (! $saleReturn->refund_type->adjustsCustomerBalance() || ! $saleReturn->customer_id) {
            return null;
        }

        $sale = $saleReturn->sale;
        $saleNumber = $sale?->sale_number ?? 'sale';

        return $this->postEntry(
            PartyType::Customer,
            $saleReturn->customer_id,
            0,
            $total,
            "Sale return {$saleReturn->number} for {$saleNumber}",
            $saleReturn->getMorphClass(),
            $saleReturn->id,
            $saleReturn->return_date,
        );
    }

    public function recordCustomerPayment(Payment $payment): CustomerLedger
    {
        $entry = $this->postEntry(
            PartyType::Customer,
            $payment->party_id,
            0,
            (float) $payment->amount,
            "Payment {$payment->number}",
            $payment->reference_type,
            $payment->reference_id,
            $payment->payment_date,
        );

        $this->accountingService->recordCustomerPayment($payment);

        return $entry;
    }

    public function recordSupplierPurchase(Purchase $purchase): ?SupplierLedger
    {
        $creditAmount = (float) $purchase->total_amount;

        if ($creditAmount <= 0) {
            return null;
        }

        $entry = $this->postEntry(
            PartyType::Supplier,
            $purchase->supplier_id,
            0,
            $creditAmount,
            "Purchase {$purchase->invoice_no}",
            $purchase->getMorphClass(),
            $purchase->id,
            $purchase->purchase_date,
        );

        $this->accountingService->recordPurchase($purchase);

        return $entry;
    }

    public function recordSupplierPaymentEntry(SupplierPayment $payment): SupplierLedger
    {
        $entry = $this->postEntry(
            PartyType::Supplier,
            $payment->supplier_id,
            (float) $payment->amount,
            0,
            'Payment for purchase '.($payment->purchase?->invoice_no ?? '#'.$payment->id),
            $payment->getMorphClass(),
            $payment->id,
            $payment->payment_date,
        );

        $this->accountingService->recordSupplierPayment($payment);

        return $entry;
    }

    public function reverseSupplierPurchase(Purchase $purchase): void
    {
        $purchase->loadMissing(['supplierPayments']);

        $this->reverseSupplierLedgerForReference($purchase->supplier_id, $purchase);

        foreach ($purchase->supplierPayments as $payment) {
            $this->reverseSupplierLedgerForReference($purchase->supplier_id, $payment);
        }

        $this->accountingService->reversePurchase($purchase);
    }

    protected function reverseSupplierLedgerForReference(int $supplierId, \Illuminate\Database\Eloquent\Model $reference): void
    {
        SupplierLedger::query()
            ->where('supplier_id', $supplierId)
            ->where('reference_type', $reference->getMorphClass())
            ->where('reference_id', $reference->getKey())
            ->orderBy('id')
            ->each(function (SupplierLedger $entry) use ($supplierId, $reference) {
                $this->postEntry(
                    PartyType::Supplier,
                    $supplierId,
                    (float) $entry->credit,
                    (float) $entry->debit,
                    "Reversal: {$entry->description}",
                    $reference->getMorphClass(),
                    $reference->getKey(),
                    $entry->entry_date,
                );
            });
    }

    public function recordSupplierPayment(Payment $payment): SupplierLedger
    {
        $entry = $this->postEntry(
            PartyType::Supplier,
            $payment->party_id,
            (float) $payment->amount,
            0,
            "Payment {$payment->number}",
            $payment->reference_type,
            $payment->reference_id,
            $payment->payment_date,
        );

        $this->accountingService->recordStandaloneSupplierPayment($payment);

        return $entry;
    }

    public function reverseCustomerSale(Sale $sale): void
    {
        if (! $sale->customer_id) {
            return;
        }

        $this->reverseCustomerSaleForParty($sale, $sale->customer_id);
        $this->accountingService->reverseSale($sale);
    }

    public function updateCustomerSale(
        Sale $sale,
        ?int $previousCustomerId,
        float $previousGrandTotal,
        float $previousPaidAmount,
        float $previousCashPaid = 0,
    ): void {
        $newCustomerId = $sale->customer_id;
        $invoiceNumber = $sale->sale_number;
        $paymentService = app(SalePaymentService::class);
        $sale->loadMissing('salePayments');
        $newCashPaid = $paymentService->cashPaidOnSale($sale);
        $cashPaidDelta = round($newCashPaid - $previousCashPaid, 2);

        if ($previousCustomerId !== $newCustomerId) {
            if ($previousCustomerId) {
                $this->reverseCustomerSaleForParty($sale, $previousCustomerId);
            }

            $this->accountingService->reverseSale($sale);

            if ($newCustomerId) {
                $this->postCustomerSaleEntries($sale, $newCustomerId);
                $this->accountingService->recordSale($sale, force: true);
            }

            return;
        }

        if (! $newCustomerId) {
            return;
        }

        $grandDelta = round((float) $sale->grand_total - $previousGrandTotal, 2);
        $paidDelta = round((float) $sale->paid_amount - $previousPaidAmount, 2);

        if ($grandDelta > 0) {
            $this->postEntry(
                PartyType::Customer,
                $newCustomerId,
                $grandDelta,
                0,
                "Sale {$invoiceNumber} adjustment (amount increased)",
                $sale->getMorphClass(),
                $sale->id,
                $sale->sale_date,
            );
        } elseif ($grandDelta < 0) {
            $this->postEntry(
                PartyType::Customer,
                $newCustomerId,
                0,
                abs($grandDelta),
                "Sale {$invoiceNumber} adjustment (amount decreased)",
                $sale->getMorphClass(),
                $sale->id,
                $sale->sale_date,
            );
        }

        if ($paidDelta > 0) {
            $this->postEntry(
                PartyType::Customer,
                $newCustomerId,
                0,
                $paidDelta,
                "Payment adjustment on Sale {$invoiceNumber}",
                $sale->getMorphClass(),
                $sale->id,
                $sale->sale_date,
            );
        } elseif ($paidDelta < 0) {
            $this->postEntry(
                PartyType::Customer,
                $newCustomerId,
                abs($paidDelta),
                0,
                "Payment reversal on Sale {$invoiceNumber}",
                $sale->getMorphClass(),
                $sale->id,
                $sale->sale_date,
            );
        }

        $this->accountingService->recordSaleAdjustment($sale, $grandDelta, $cashPaidDelta);
    }

    protected function reverseCustomerSaleForParty(Sale $sale, int $customerId): void
    {
        CustomerLedger::query()
            ->where('customer_id', $customerId)
            ->where('reference_type', $sale->getMorphClass())
            ->where('reference_id', $sale->id)
            ->orderBy('id')
            ->each(function (CustomerLedger $entry) use ($sale, $customerId) {
                $this->postEntry(
                    PartyType::Customer,
                    $customerId,
                    (float) $entry->credit,
                    (float) $entry->debit,
                    "Reversal: {$entry->description}",
                    $sale->getMorphClass(),
                    $sale->id,
                    $entry->entry_date,
                );
            });
    }

    /**
     * @return list<CustomerLedger>
     */
    protected function postCustomerSaleEntries(Sale $sale, int $customerId): array
    {
        $grandTotal = round((float) $sale->grand_total, 2);
        $cashPaid = app(SalePaymentService::class)->cashPaidOnSale($sale);
        $entries = [];
        $invoiceNumber = $sale->sale_number;
        $entryDate = $sale->sale_date;

        if ($grandTotal > 0) {
            $entries[] = $this->postEntry(
                PartyType::Customer,
                $customerId,
                $grandTotal,
                0,
                "Sale {$invoiceNumber}",
                $sale->getMorphClass(),
                $sale->id,
                $entryDate,
            );
        }

        if ($cashPaid > 0) {
            $entries[] = $this->postEntry(
                PartyType::Customer,
                $customerId,
                0,
                $cashPaid,
                "Payment on Sale {$invoiceNumber}",
                $sale->getMorphClass(),
                $sale->id,
                $entryDate,
            );
        }

        return $entries;
    }

    protected function saleLedgerExists(Sale $sale): bool
    {
        return CustomerLedger::query()
            ->where('customer_id', $sale->customer_id)
            ->where('reference_type', $sale->getMorphClass())
            ->where('reference_id', $sale->id)
            ->exists();
    }

    protected function updatePartyBalance(PartyType $partyType, int $partyId, float $balance): void
    {
        match ($partyType) {
            PartyType::Customer => Customer::query()->whereKey($partyId)->update(['balance' => $balance]),
            PartyType::Supplier => Supplier::query()->whereKey($partyId)->update(['balance' => $balance]),
        };
    }
}
