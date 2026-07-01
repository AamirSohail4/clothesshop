<?php

namespace App\Services\Accounting;

use App\Enums\EntryType;
use App\Enums\PaymentMode;
use App\Enums\RefundType;
use App\Models\Account;
use App\Models\DailyCashClose;
use App\Models\Expense;
use App\Models\JournalTransaction;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SupplierPayment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class AccountingService
{
    /** @var array<string, Account|null> */
    protected array $accountCache = [];

    /**
     * @param  list<array{account: string, type: string, amount: float}>  $lines
     */
    public function postJournal(
        array $lines,
        string $description,
        Model $reference,
        Carbon $entryDate,
    ): JournalTransaction {
        $normalized = $this->normalizeLines($lines);

        if ($normalized === []) {
            throw new InvalidArgumentException('Journal must contain at least one entry.');
        }

        $totalDebit = round(array_sum(array_map(
            fn (array $line) => $line['type'] === EntryType::Debit ? $line['amount'] : 0,
            $normalized
        )), 2);

        $totalCredit = round(array_sum(array_map(
            fn (array $line) => $line['type'] === EntryType::Credit ? $line['amount'] : 0,
            $normalized
        )), 2);

        if ($totalDebit !== $totalCredit) {
            throw new InvalidArgumentException("Journal is unbalanced. Debit {$totalDebit} != Credit {$totalCredit}.");
        }

        return DB::transaction(function () use ($normalized, $description, $reference, $entryDate, $totalDebit) {
            if ($totalDebit <= 0) {
                throw new InvalidArgumentException('Journal amount must be greater than zero.');
            }

            $transaction = JournalTransaction::query()->create([
                'reference_type' => $reference->getMorphClass(),
                'reference_id' => $reference->getKey(),
                'description' => $description,
                'entry_date' => $entryDate,
                'created_by' => Auth::id(),
            ]);

            foreach ($normalized as $line) {
                $account = $this->account($line['account']);

                LedgerEntry::query()->create([
                    'journal_transaction_id' => $transaction->id,
                    'account_id' => $account->id,
                    'type' => $line['type'],
                    'amount' => $line['amount'],
                    'reference_type' => $reference->getMorphClass(),
                    'reference_id' => $reference->getKey(),
                    'description' => $description,
                    'entry_date' => $entryDate,
                    'created_by' => Auth::id(),
                ]);

                $account->applyEntry($line['type'], $line['amount']);
            }

            return $transaction;
        });
    }

    public function recordSale(Sale $sale, bool $force = false): ?JournalTransaction
    {
        if (! $force && $this->journalExists($sale, "Sale {$sale->sale_number}")) {
            return null;
        }

        $grandTotal = round((float) $sale->grand_total, 2);
        $cashPaid = app(\App\Services\Sales\SalePaymentService::class)->cashPaidOnSale($sale);
        $lines = [];

        if ($grandTotal > 0) {
            $lines[] = ['account' => 'customer', 'type' => 'debit', 'amount' => $grandTotal];
            $lines[] = ['account' => 'sales', 'type' => 'credit', 'amount' => $grandTotal];
        }

        if ($cashPaid > 0) {
            $lines[] = ['account' => $this->cashAccountCode($sale->payment_mode), 'type' => 'debit', 'amount' => $cashPaid];
            $lines[] = ['account' => 'customer', 'type' => 'credit', 'amount' => $cashPaid];
        }

        if ($lines === []) {
            return null;
        }

        return $this->postJournal($lines, "Sale {$sale->sale_number}", $sale, $sale->sale_date);
    }

    public function recordSaleAdjustment(
        Sale $sale,
        float $grandDelta,
        float $cashPaidDelta,
    ): ?JournalTransaction {
        $lines = [];
        $invoiceNumber = $sale->sale_number;

        if ($grandDelta > 0) {
            $lines[] = ['account' => 'customer', 'type' => 'debit', 'amount' => $grandDelta];
            $lines[] = ['account' => 'sales', 'type' => 'credit', 'amount' => $grandDelta];
        } elseif ($grandDelta < 0) {
            $amount = abs($grandDelta);
            $lines[] = ['account' => 'sales', 'type' => 'debit', 'amount' => $amount];
            $lines[] = ['account' => 'customer', 'type' => 'credit', 'amount' => $amount];
        }

        if ($cashPaidDelta > 0) {
            $lines[] = ['account' => $this->cashAccountCode($sale->payment_mode), 'type' => 'debit', 'amount' => $cashPaidDelta];
            $lines[] = ['account' => 'customer', 'type' => 'credit', 'amount' => $cashPaidDelta];
        } elseif ($cashPaidDelta < 0) {
            $amount = abs($cashPaidDelta);
            $lines[] = ['account' => 'customer', 'type' => 'debit', 'amount' => $amount];
            $lines[] = ['account' => $this->cashAccountCode($sale->payment_mode), 'type' => 'credit', 'amount' => $amount];
        }

        if ($lines === []) {
            return null;
        }

        $sequence = JournalTransaction::query()
            ->where('reference_type', $sale->getMorphClass())
            ->where('reference_id', $sale->id)
            ->where('description', 'like', "Sale {$invoiceNumber} adjustment%")
            ->count() + 1;

        return $this->postJournal(
            $lines,
            "Sale {$invoiceNumber} adjustment #{$sequence}",
            $sale,
            $sale->sale_date,
        );
    }

    public function reverseSale(Sale $sale): void
    {
        $this->reverseJournalsFor($sale);
    }

    public function reversePurchase(Purchase $purchase): void
    {
        $this->reverseJournalsFor($purchase);

        $purchase->loadMissing('supplierPayments');

        foreach ($purchase->supplierPayments as $payment) {
            $this->reverseJournalsFor($payment);
        }
    }

    public function reverseJournalsFor(Model $reference): void
    {
        JournalTransaction::query()
            ->where('reference_type', $reference->getMorphClass())
            ->where('reference_id', $reference->getKey())
            ->with('ledgerEntries.account')
            ->orderBy('id')
            ->each(function (JournalTransaction $transaction) use ($reference) {
                $lines = $transaction->ledgerEntries->map(fn (LedgerEntry $entry) => [
                    'account' => $entry->account->code,
                    'type' => $entry->type === EntryType::Debit ? 'credit' : 'debit',
                    'amount' => (float) $entry->amount,
                ])->all();

                if ($lines !== []) {
                    $this->postJournal(
                        $lines,
                        "Reversal: {$transaction->description}",
                        $reference,
                        $transaction->entry_date,
                    );
                }
            });
    }

    public function recordPurchase(Purchase $purchase): ?JournalTransaction
    {
        if ($this->journalExists($purchase, "Purchase {$purchase->invoice_no}")) {
            return null;
        }

        $amount = round((float) $purchase->total_amount, 2);

        if ($amount <= 0) {
            return null;
        }

        return $this->postJournal(
            [
                ['account' => 'purchase', 'type' => 'debit', 'amount' => $amount],
                ['account' => 'supplier', 'type' => 'credit', 'amount' => $amount],
            ],
            "Purchase {$purchase->invoice_no}",
            $purchase,
            $purchase->purchase_date,
        );
    }

    public function recordSupplierPayment(SupplierPayment $payment): ?JournalTransaction
    {
        $description = 'Supplier payment '.($payment->purchase?->invoice_no ?? "#{$payment->id}");

        if ($this->journalExists($payment, $description)) {
            return null;
        }

        $amount = round((float) $payment->amount, 2);

        if ($amount <= 0) {
            return null;
        }

        return $this->postJournal(
            [
                ['account' => 'supplier', 'type' => 'debit', 'amount' => $amount],
                ['account' => $this->cashAccountCodeFromMethod($payment->payment_method), 'type' => 'credit', 'amount' => $amount],
            ],
            $description,
            $payment,
            $payment->payment_date,
        );
    }

    public function recordCustomerPayment(Payment $payment): ?JournalTransaction
    {
        $description = "Customer payment {$payment->number}";

        if ($this->journalExists($payment, $description)) {
            return null;
        }

        $amount = round((float) $payment->amount, 2);

        if ($amount <= 0) {
            return null;
        }

        return $this->postJournal(
            [
                ['account' => $this->cashAccountCode($payment->mode), 'type' => 'debit', 'amount' => $amount],
                ['account' => 'customer', 'type' => 'credit', 'amount' => $amount],
            ],
            $description,
            $payment,
            $payment->payment_date,
        );
    }

    public function recordStandaloneSupplierPayment(Payment $payment): ?JournalTransaction
    {
        $description = "Supplier payment {$payment->number}";

        if ($this->journalExists($payment, $description)) {
            return null;
        }

        $amount = round((float) $payment->amount, 2);

        if ($amount <= 0) {
            return null;
        }

        return $this->postJournal(
            [
                ['account' => 'supplier', 'type' => 'debit', 'amount' => $amount],
                ['account' => $this->cashAccountCode($payment->mode), 'type' => 'credit', 'amount' => $amount],
            ],
            $description,
            $payment,
            $payment->payment_date,
        );
    }

    public function recordExpense(Expense $expense): ?JournalTransaction
    {
        $description = "Expense: {$expense->description}";

        if ($this->journalExists($expense, $description)) {
            return null;
        }

        $amount = round((float) $expense->amount, 2);

        return $this->postJournal(
            [
                ['account' => 'expense', 'type' => 'debit', 'amount' => $amount],
                ['account' => $this->cashAccountCodeFromMethod($expense->payment_method), 'type' => 'credit', 'amount' => $amount],
            ],
            $description,
            $expense,
            $expense->expense_date,
        );
    }

    public function recordCashOverShort(DailyCashClose $close, float $variance): ?JournalTransaction
    {
        $amount = round(abs($variance), 2);

        if ($amount < 0.01) {
            return null;
        }

        $description = 'Daily cash close variance '.$close->closing_date->format('Y-m-d');

        if ($variance < 0) {
            $lines = [
                ['account' => 'cash_over_short', 'type' => 'debit', 'amount' => $amount],
                ['account' => 'cash', 'type' => 'credit', 'amount' => $amount],
            ];
        } else {
            $lines = [
                ['account' => 'cash', 'type' => 'debit', 'amount' => $amount],
                ['account' => 'cash_over_short', 'type' => 'credit', 'amount' => $amount],
            ];
        }

        return $this->postJournal($lines, $description, $close, $close->closing_date);
    }

    public function reverseJournal(JournalTransaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $transaction->load('ledgerEntries');

            foreach ($transaction->ledgerEntries as $entry) {
                $account = Account::query()->lockForUpdate()->findOrFail($entry->account_id);
                $opposite = $entry->type === EntryType::Debit ? EntryType::Credit : EntryType::Debit;
                $account->applyEntry($opposite, (float) $entry->amount);
            }

            LedgerEntry::query()
                ->where('journal_transaction_id', $transaction->id)
                ->delete();

            $transaction->delete();
        });
    }

    public function recordSaleReturn(SaleReturn $saleReturn): ?JournalTransaction
    {
        $description = "Sale return {$saleReturn->number}";

        if ($this->journalExists($saleReturn, $description)) {
            return null;
        }

        $total = round((float) $saleReturn->total, 2);

        if ($total <= 0) {
            return null;
        }

        $creditAccount = match ($saleReturn->refund_type) {
            RefundType::Cash => 'cash',
            RefundType::Bank => 'bank',
            RefundType::AdjustBalance => 'customer',
        };

        return $this->postJournal(
            [
                ['account' => 'sales', 'type' => 'debit', 'amount' => $total],
                ['account' => $creditAccount, 'type' => 'credit', 'amount' => $total],
            ],
            $description,
            $saleReturn,
            $saleReturn->return_date,
        );
    }

    protected function journalExists(Model $reference, string $description): bool
    {
        return JournalTransaction::query()
            ->where('reference_type', $reference->getMorphClass())
            ->where('reference_id', $reference->getKey())
            ->where('description', $description)
            ->exists();
    }

    protected function account(string $code): Account
    {
        if (! array_key_exists($code, $this->accountCache)) {
            $this->accountCache[$code] = Account::query()->where('code', $code)->first();
        }

        $account = $this->accountCache[$code];

        if (! $account) {
            throw new RuntimeException("Account [{$code}] is not configured.");
        }

        return $account;
    }

    protected function cashAccountCode(PaymentMode $mode): string
    {
        return match ($mode) {
            PaymentMode::Cash => 'cash',
            default => 'bank',
        };
    }

    protected function cashAccountCodeFromMethod(string $method): string
    {
        return $method === 'cash' ? 'cash' : 'bank';
    }

    /**
     * @param  list<array{account: string, type: string, amount: float}>  $lines
     * @return list<array{account: string, type: EntryType, amount: float}>
     */
    protected function normalizeLines(array $lines): array
    {
        $normalized = [];

        foreach ($lines as $line) {
            $amount = round((float) ($line['amount'] ?? 0), 2);

            if ($amount <= 0) {
                continue;
            }

            $type = EntryType::from($line['type']);

            $normalized[] = [
                'account' => (string) $line['account'],
                'type' => $type,
                'amount' => $amount,
            ];
        }

        return $normalized;
    }
}
