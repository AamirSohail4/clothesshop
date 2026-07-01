<?php

namespace App\Services\Reports;

use App\Enums\EntryType;
use App\Enums\PaymentMode;
use App\Enums\PartyType;
use App\Enums\RefundType;
use App\Models\Account;
use App\Models\DailyCashClose;
use App\Models\Expense;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\SupplierPayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DailyCashReportService
{
    public function resolveDate(Request $request): Carbon
    {
        $date = $request->query('date');

        if (is_string($date) && $date !== '') {
            try {
                return Carbon::parse($date)->startOfDay();
            } catch (\Throwable) {
                // Fall through to today.
            }
        }

        return today();
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Carbon $date): array
    {
        $previousDate = $date->copy()->subDay();

        $openingCash = $this->cashBalanceAtEndOf($previousDate);
        $cashSales = $this->sumSaleCashPayments($date);
        $customerRecoveries = $this->sumCustomerCashReceipts($date);
        $expenses = $this->sumCashExpenses($date);
        $supplierPayments = $this->sumSupplierCashPayments($date);
        $saleReturnRefunds = $this->sumCashSaleReturnRefunds($date);

        $totalCashIn = round($cashSales + $customerRecoveries, 2);
        $totalCashOut = round($expenses + $supplierPayments + $saleReturnRefunds, 2);

        $closingCash = round(
            $openingCash + $totalCashIn - $totalCashOut,
            2
        );

        $cashIn = $this->cashInMovements($date);
        $cashOut = $this->cashOutMovements($date);

        return [
            'date' => $date,
            'is_today' => $date->isToday(),
            'previous_date' => $previousDate,
            'summary' => [
                'opening_cash' => $openingCash,
                'cash_sales' => $cashSales,
                'customer_recoveries' => $customerRecoveries,
                'expenses' => $expenses,
                'supplier_payments' => $supplierPayments,
                'sale_return_refunds' => $saleReturnRefunds,
                'closing_cash' => $closingCash,
            ],
            'cash_in' => $cashIn,
            'cash_out' => $cashOut,
            'totals' => [
                'cash_in' => $totalCashIn,
                'cash_out' => $totalCashOut,
                'net_movement' => round($totalCashIn - $totalCashOut, 2),
            ],
            'movements' => collect($cashIn)
                ->concat($cashOut)
                ->sortBy(['sort_order', 'reference'])
                ->values()
                ->all(),
            'close' => $this->closeForDate($date),
        ];
    }

    /**
     * @return list<list<string>>
     */
    public function excelRows(array $report): array
    {
        /** @var Carbon $date */
        $date = $report['date'];
        $summary = $report['summary'];
        $cashIn = $report['cash_in'];
        $cashOut = $report['cash_out'];
        $totals = $report['totals'];
        /** @var DailyCashClose|null $close */
        $close = $report['close'];

        $fmt = fn (float $amount) => number_format($amount, 2, '.', '');

        $rows = [
            ['Daily Cash Report', '', '', ''],
            ['Date', $date->format('d M Y'), '', ''],
            [],
            ['Opening cash', $fmt($summary['opening_cash']), '', ''],
            [],
            ['Cash received', 'Amount', 'Cash paid out', 'Amount'],
        ];

        $maxRows = max(count($cashIn), count($cashOut), 1);

        for ($i = 0; $i < $maxRows; $i++) {
            $in = $cashIn[$i] ?? null;
            $out = $cashOut[$i] ?? null;

            $rows[] = [
                $in ? $in['detail_en'] : '',
                $in ? $fmt((float) $in['amount']) : '',
                $out ? $out['detail_en'] : '',
                $out ? $fmt((float) $out['amount']) : '',
            ];
        }

        $rows[] = ['Total cash in', $fmt($totals['cash_in']), 'Total cash out', $fmt($totals['cash_out'])];
        $rows[] = [];
        $rows[] = ['Net movement (in − out)', $fmt($totals['net_movement']), '', ''];
        $rows[] = ['Book closing cash', $fmt($summary['closing_cash']), '', ''];

        if ($close) {
            $rows[] = ['Physical count', $fmt((float) $close->counted_cash), '', ''];
            $rows[] = ['Difference (count − book)', $fmt((float) $close->variance), '', ''];
        }

        return $rows;
    }

    /**
     * Cash balance at end of a calendar day (used as next day's opening).
     */
    public function cashBalanceAtEndOf(Carbon $date): float
    {
        $accountId = $this->cashAccountId();

        if (! $accountId) {
            return 0.0;
        }

        $opening = (float) (Account::query()->whereKey($accountId)->value('opening_balance') ?? 0);
        $dateStr = $date->toDateString();

        $debits = (float) LedgerEntry::query()
            ->where('account_id', $accountId)
            ->where('type', EntryType::Debit)
            ->whereDate('entry_date', '<=', $dateStr)
            ->sum('amount');

        $credits = (float) LedgerEntry::query()
            ->where('account_id', $accountId)
            ->where('type', EntryType::Credit)
            ->whereDate('entry_date', '<=', $dateStr)
            ->sum('amount');

        return round($opening + $debits - $credits, 2);
    }

    protected function closeForDate(Carbon $date): ?DailyCashClose
    {
        return DailyCashClose::query()
            ->with('closer:id,name')
            ->whereDate('closing_date', $date)
            ->first();
    }

    protected function cashAccountId(): ?int
    {
        return Account::query()->where('code', 'cash')->value('id');
    }

    protected function sumSaleCashPayments(Carbon $date): float
    {
        return round((float) $this->pointOfSaleCashPaymentsQuery($date)->sum('amount'), 2);
    }

    /**
     * Cash received at sale time — excludes allocations from standalone customer receipts
     * (those are counted once under customer recoveries).
     */
    protected function pointOfSaleCashPaymentsQuery(Carbon $date)
    {
        return SalePayment::query()
            ->where('payment_mode', PaymentMode::Cash)
            ->whereDate('payment_date', $date)
            ->where(function ($query) {
                $query->whereNull('notes')
                    ->orWhere('notes', 'not like', 'Receipt %');
            });
    }

    protected function sumCustomerCashReceipts(Carbon $date): float
    {
        return round((float) Payment::query()
            ->where('party_type', PartyType::Customer)
            ->where('mode', PaymentMode::Cash)
            ->whereDate('payment_date', $date)
            ->sum('amount'), 2);
    }

    protected function sumCashExpenses(Carbon $date): float
    {
        return round((float) Expense::query()
            ->where('payment_method', 'cash')
            ->whereDate('expense_date', $date)
            ->sum('amount'), 2);
    }

    protected function sumSupplierCashPayments(Carbon $date): float
    {
        return round((float) SupplierPayment::query()
            ->where('payment_method', 'cash')
            ->whereDate('payment_date', $date)
            ->sum('amount'), 2);
    }

    protected function sumCashSaleReturnRefunds(Carbon $date): float
    {
        return round((float) SaleReturn::query()
            ->where('refund_type', RefundType::Cash)
            ->whereDate('return_date', $date)
            ->sum('total'), 2);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function cashInMovements(Carbon $date): array
    {
        $movements = collect();

        $this->pointOfSaleCashPaymentsQuery($date)
            ->with(['sale:id,sale_number,customer_id', 'sale.customer:id,name'])
            ->orderBy('id')
            ->get()
            ->each(function (SalePayment $payment) use ($movements) {
                $invoice = $payment->sale?->sale_number ?? $payment->payment_number;
                $customer = $payment->sale?->customer?->name ?? '';
                $detail = bilingual('reports.mov_cash_sale', replace: [
                    'invoice' => $invoice,
                    'name' => $customer !== '' ? $customer : __('reports.walk_in_customer'),
                ]);

                $movements->push([
                    'direction' => 'in',
                    'detail_en' => $detail['en'],
                    'detail_ur' => $detail['ur'],
                    'amount' => (float) $payment->amount,
                    'sort_order' => 1,
                    'reference' => $invoice,
                ]);
            });

        Payment::query()
            ->with('customer:id,name')
            ->where('party_type', PartyType::Customer)
            ->where('mode', PaymentMode::Cash)
            ->whereDate('payment_date', $date)
            ->orderBy('id')
            ->get()
            ->each(function (Payment $payment) use ($movements) {
                $detail = bilingual('reports.mov_customer_paid', replace: [
                    'name' => $payment->customer?->name ?? __('reports.a_customer'),
                ]);

                $movements->push([
                    'direction' => 'in',
                    'detail_en' => $detail['en'],
                    'detail_ur' => $detail['ur'],
                    'amount' => (float) $payment->amount,
                    'sort_order' => 2,
                    'reference' => $payment->number,
                ]);
            });

        /** @var Collection<int, array<string, mixed>> $movements */
        return $movements
            ->sortBy(['sort_order', 'reference'])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function cashOutMovements(Carbon $date): array
    {
        $movements = collect();

        Expense::query()
            ->where('payment_method', 'cash')
            ->whereDate('expense_date', $date)
            ->orderBy('id')
            ->get()
            ->each(function (Expense $expense) use ($movements) {
                $what = $expense->description ?: ($expense->category ?: __('reports.shop_expense'));
                $detail = bilingual('reports.mov_expense', replace: ['what' => $what]);

                $movements->push([
                    'direction' => 'out',
                    'detail_en' => $detail['en'],
                    'detail_ur' => $detail['ur'],
                    'amount' => (float) $expense->amount,
                    'sort_order' => 3,
                    'reference' => $expense->reference_number ?: ('#'.$expense->id),
                ]);
            });

        SupplierPayment::query()
            ->with(['supplier:id,name', 'purchase:id,invoice_no'])
            ->where('payment_method', 'cash')
            ->whereDate('payment_date', $date)
            ->orderBy('id')
            ->get()
            ->each(function (SupplierPayment $payment) use ($movements) {
                $detail = bilingual('reports.mov_supplier', replace: [
                    'name' => $payment->supplier?->name ?? __('reports.a_supplier'),
                ]);

                $movements->push([
                    'direction' => 'out',
                    'detail_en' => $detail['en'],
                    'detail_ur' => $detail['ur'],
                    'amount' => (float) $payment->amount,
                    'sort_order' => 4,
                    'reference' => $payment->purchase?->invoice_no ?? $payment->reference_no,
                ]);
            });

        SaleReturn::query()
            ->with(['sale:id,sale_number', 'customer:id,name'])
            ->where('refund_type', RefundType::Cash)
            ->whereDate('return_date', $date)
            ->orderBy('id')
            ->get()
            ->each(function (SaleReturn $saleReturn) use ($movements) {
                $detail = bilingual('reports.mov_return', replace: [
                    'number' => $saleReturn->number,
                    'name' => $saleReturn->customer?->name ?? ($saleReturn->sale?->sale_number ?? ''),
                ]);

                $movements->push([
                    'direction' => 'out',
                    'detail_en' => $detail['en'],
                    'detail_ur' => $detail['ur'],
                    'amount' => (float) $saleReturn->total,
                    'sort_order' => 5,
                    'reference' => $saleReturn->number,
                ]);
            });

        /** @var Collection<int, array<string, mixed>> $movements */
        return $movements
            ->sortBy(['sort_order', 'reference'])
            ->values()
            ->all();
    }
}
