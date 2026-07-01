<?php

namespace App\Services\Reports;

use App\Models\DailyCashClose;
use App\Models\JournalTransaction;
use App\Services\Accounting\AccountingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DailyCashCloseService
{
    public function __construct(
        protected DailyCashReportService $reportService,
        protected AccountingService $accountingService,
    ) {}

    public function close(Carbon $date, float $countedCash, ?string $notes = null): DailyCashClose
    {
        return DB::transaction(function () use ($date, $countedCash, $notes) {
            $existing = DailyCashClose::query()
                ->whereDate('closing_date', $date)
                ->first();

            if ($existing?->journal_transaction_id) {
                $journal = JournalTransaction::query()->find($existing->journal_transaction_id);

                if ($journal) {
                    $this->accountingService->reverseJournal($journal);
                }
            }

            $report = $this->reportService->build($date);
            $summary = $report['summary'];
            $bookClosing = (float) $summary['closing_cash'];
            $countedCash = round($countedCash, 2);
            $variance = round($countedCash - $bookClosing, 2);

            $close = DailyCashClose::query()->updateOrCreate(
                ['closing_date' => $date->toDateString()],
                [
                    'opening_cash' => $summary['opening_cash'],
                    'total_cash_in' => $report['totals']['cash_in'],
                    'total_cash_out' => $report['totals']['cash_out'],
                    'book_closing_cash' => $bookClosing,
                    'counted_cash' => $countedCash,
                    'variance' => $variance,
                    'notes' => $notes,
                    'journal_transaction_id' => null,
                    'closed_by' => Auth::id(),
                ]
            );

            $journal = $this->accountingService->recordCashOverShort($close, $variance);

            if ($journal) {
                $close->update(['journal_transaction_id' => $journal->id]);
            }

            return $close->fresh(['closer']);
        });
    }
}
