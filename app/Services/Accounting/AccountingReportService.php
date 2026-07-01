<?php

namespace App\Services\Accounting;

use App\Enums\AccountType;
use App\Enums\EntryType;
use App\Models\Account;
use App\Models\LedgerEntry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AccountingReportService
{
    public function __construct(
        protected AccountingService $accountingService,
    ) {}

    /**
     * @return array{date_from: string, date_to: string, account_id: string, type: string, search: string}
     */
    public function ledgerFilters(Request $request): array
    {
        return [
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
            'account_id' => (string) $request->query('account_id', ''),
            'type' => (string) $request->query('type', ''),
            'search' => trim((string) $request->query('search', '')),
        ];
    }

    public function ledgerQuery(Request $request): Builder
    {
        $filters = $this->ledgerFilters($request);

        $query = LedgerEntry::query()
            ->with(['account:id,code,name,type', 'journalTransaction:id,description'])
            ->orderByDesc('entry_date')
            ->orderByDesc('id');

        if ($filters['account_id'] !== '') {
            $query->where('account_id', (int) $filters['account_id']);
        }

        if ($filters['type'] !== '') {
            $query->where('type', $filters['type']);
        }

        if ($filters['date_from'] !== '') {
            $query->whereDate('entry_date', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->whereDate('entry_date', '<=', $filters['date_to']);
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhereHas('account', fn (Builder $aq) => $aq
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%"));
            });
        }

        return $query;
    }

    public function paginatedLedger(Request $request): LengthAwarePaginator
    {
        return $this->ledgerQuery($request)->paginate(25)->withQueryString();
    }

    /**
     * @return array{date_from: string, date_to: string}
     */
    public function reportFilters(Request $request): array
    {
        return [
            'date_from' => (string) $request->query('date_from', now()->startOfYear()->toDateString()),
            'date_to' => (string) $request->query('date_to', now()->toDateString()),
        ];
    }

    /**
     * @return array{
     *   rows: list<array{account: Account, debit: float, credit: float}>,
     *   total_debit: float,
     *   total_credit: float,
     *   balanced: bool
     * }
     */
    public function trialBalance(string $dateFrom, string $dateTo): array
    {
        $accounts = Account::query()->orderBy('type')->orderBy('name')->get();
        $rows = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($accounts as $account) {
            $debitSum = (float) LedgerEntry::query()
                ->where('account_id', $account->id)
                ->where('type', EntryType::Debit)
                ->whereDate('entry_date', '>=', $dateFrom)
                ->whereDate('entry_date', '<=', $dateTo)
                ->sum('amount');

            $creditSum = (float) LedgerEntry::query()
                ->where('account_id', $account->id)
                ->where('type', EntryType::Credit)
                ->whereDate('entry_date', '>=', $dateFrom)
                ->whereDate('entry_date', '<=', $dateTo)
                ->sum('amount');

            $opening = (float) $account->opening_balance;
            if ($account->type->normalBalanceIsDebit()) {
                $net = $opening + $debitSum - $creditSum;
            } else {
                $net = $opening + $creditSum - $debitSum;
            }

            if (abs($net) < 0.005 && $debitSum == 0 && $creditSum == 0) {
                continue;
            }

            $debitBalance = $net > 0 && $account->type->normalBalanceIsDebit() ? $net : ($net < 0 && ! $account->type->normalBalanceIsDebit() ? abs($net) : 0);
            $creditBalance = $net > 0 && ! $account->type->normalBalanceIsDebit() ? $net : ($net < 0 && $account->type->normalBalanceIsDebit() ? abs($net) : 0);

            if ($debitBalance > 0 || $creditBalance > 0) {
                $rows[] = [
                    'account' => $account,
                    'debit' => round($debitBalance, 2),
                    'credit' => round($creditBalance, 2),
                ];
                $totalDebit += $debitBalance;
                $totalCredit += $creditBalance;
            }
        }

        $totalDebit = round($totalDebit, 2);
        $totalCredit = round($totalCredit, 2);

        return [
            'rows' => $rows,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'balanced' => $totalDebit === $totalCredit,
        ];
    }

    /**
     * @return array{
     *   sales_income: float,
     *   purchase_expense: float,
     *   operating_expenses: float,
     *   gross_profit: float,
     *   net_profit: float,
     *   cash_inflow: float,
     *   bank_inflow: float,
     *   cash_outflow: float,
     *   bank_outflow: float
     * }
     */
    public function profitAndLoss(string $dateFrom, string $dateTo): array
    {
        $salesIncome = $this->accountCreditTotal('sales', $dateFrom, $dateTo)
            - $this->accountDebitTotal('sales', $dateFrom, $dateTo);

        $purchaseExpense = $this->accountDebitTotal('purchase', $dateFrom, $dateTo)
            - $this->accountCreditTotal('purchase', $dateFrom, $dateTo);

        $operatingExpenses = $this->accountDebitTotal('expense', $dateFrom, $dateTo)
            - $this->accountCreditTotal('expense', $dateFrom, $dateTo);

        $salesIncome = round(max(0, $salesIncome), 2);
        $purchaseExpense = round(max(0, $purchaseExpense), 2);
        $operatingExpenses = round(max(0, $operatingExpenses), 2);

        $grossProfit = round($salesIncome - $purchaseExpense, 2);
        $netProfit = round($grossProfit - $operatingExpenses, 2);

        return [
            'sales_income' => $salesIncome,
            'purchase_expense' => $purchaseExpense,
            'operating_expenses' => $operatingExpenses,
            'gross_profit' => $grossProfit,
            'net_profit' => $netProfit,
            'cash_inflow' => $this->accountDebitTotal('cash', $dateFrom, $dateTo),
            'bank_inflow' => $this->accountDebitTotal('bank', $dateFrom, $dateTo),
            'cash_outflow' => $this->accountCreditTotal('cash', $dateFrom, $dateTo),
            'bank_outflow' => $this->accountCreditTotal('bank', $dateFrom, $dateTo),
        ];
    }

    public function accountsWithBalances(): Collection
    {
        return Account::query()->orderBy('type')->orderBy('name')->get();
    }

    /**
     * @return array{debit: float, credit: float, net: float}
     */
    public function accountSummary(int $accountId, string $dateFrom, string $dateTo): array
    {
        $debit = $this->sumEntries($accountId, EntryType::Debit, $dateFrom, $dateTo);
        $credit = $this->sumEntries($accountId, EntryType::Credit, $dateFrom, $dateTo);

        return [
            'debit' => $debit,
            'credit' => $credit,
            'net' => round($debit - $credit, 2),
        ];
    }

    protected function accountDebitTotal(string $code, string $dateFrom, string $dateTo): float
    {
        $accountId = Account::query()->where('code', $code)->value('id');

        if (! $accountId) {
            return 0.0;
        }

        return $this->sumEntries((int) $accountId, EntryType::Debit, $dateFrom, $dateTo);
    }

    protected function accountCreditTotal(string $code, string $dateFrom, string $dateTo): float
    {
        $accountId = Account::query()->where('code', $code)->value('id');

        if (! $accountId) {
            return 0.0;
        }

        return $this->sumEntries((int) $accountId, EntryType::Credit, $dateFrom, $dateTo);
    }

    protected function sumEntries(int $accountId, EntryType $type, string $dateFrom, string $dateTo): float
    {
        return round((float) LedgerEntry::query()
            ->where('account_id', $accountId)
            ->where('type', $type)
            ->whereDate('entry_date', '>=', $dateFrom)
            ->whereDate('entry_date', '<=', $dateTo)
            ->sum('amount'), 2);
    }

    public function globalLedgerBalance(): array
    {
        $totalDebit = round((float) LedgerEntry::query()->where('type', EntryType::Debit)->sum('amount'), 2);
        $totalCredit = round((float) LedgerEntry::query()->where('type', EntryType::Credit)->sum('amount'), 2);

        return [
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'balanced' => $totalDebit === $totalCredit,
        ];
    }
}
