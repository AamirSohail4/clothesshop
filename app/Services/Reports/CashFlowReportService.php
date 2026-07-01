<?php

namespace App\Services\Reports;

use App\Enums\EntryType;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\LedgerEntry;
use App\Models\Supplier;
use App\Services\Accounting\AccountingReportService;

class CashFlowReportService
{
    public function __construct(
        protected AccountingReportService $accountingReportService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(string $dateFrom, string $dateTo): array
    {
        $pnl = $this->accountingReportService->profitAndLoss($dateFrom, $dateTo);
        $accounts = $this->accountSummaries($dateFrom, $dateTo);

        $receivables = (float) Customer::query()->sum('balance');
        $payables = (float) Supplier::query()->sum('balance');
        $expenses = (float) Expense::query()
            ->whereBetween('expense_date', [$dateFrom, $dateTo])
            ->sum('amount');

        $cashIn = $pnl['cash_inflow'] + $pnl['bank_inflow'];
        $cashOut = $pnl['cash_outflow'] + $pnl['bank_outflow'];
        $netMovement = round($cashIn - $cashOut, 2);

        return [
            'summary' => [
                'cash_balance' => $this->accountBalance('cash'),
                'bank_balance' => $this->accountBalance('bank'),
                'total_liquid' => round($this->accountBalance('cash') + $this->accountBalance('bank'), 2),
                'receivables' => $receivables,
                'payables' => $payables,
                'period_inflow' => $cashIn,
                'period_outflow' => $cashOut,
                'net_movement' => $netMovement,
                'expenses' => $expenses,
            ],
            'accounts' => $accounts,
            'cash_ledger' => $this->recentEntries(['cash', 'bank'], $dateFrom, $dateTo, 15),
            'pnl' => $pnl,
        ];
    }

    protected function accountBalance(string $code): float
    {
        return (float) (Account::query()->where('code', $code)->value('current_balance') ?? 0);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function accountSummaries(string $dateFrom, string $dateTo): array
    {
        $codes = ['cash', 'bank', 'customer', 'supplier', 'sales', 'purchase', 'expense'];

        return Account::query()
            ->whereIn('code', $codes)
            ->orderBy('type')
            ->get()
            ->map(function (Account $account) use ($dateFrom, $dateTo) {
                $debit = $this->sumEntries($account->id, EntryType::Debit, $dateFrom, $dateTo);
                $credit = $this->sumEntries($account->id, EntryType::Credit, $dateFrom, $dateTo);

                return [
                    'account' => $account,
                    'current_balance' => (float) $account->current_balance,
                    'period_debit' => $debit,
                    'period_credit' => $credit,
                    'period_net' => round($debit - $credit, 2),
                ];
            })
            ->all();
    }

    /**
     * @param  list<string>  $codes
     * @return list<LedgerEntry>
     */
    protected function recentEntries(array $codes, string $dateFrom, string $dateTo, int $limit): array
    {
        $accountIds = Account::query()->whereIn('code', $codes)->pluck('id');

        return LedgerEntry::query()
            ->with('account:id,code,name')
            ->whereIn('account_id', $accountIds)
            ->whereBetween('entry_date', [$dateFrom, $dateTo])
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->all();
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
}
