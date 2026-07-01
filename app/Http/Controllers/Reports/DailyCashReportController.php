<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\CloseDailyCashRequest;
use App\Services\Reports\DailyCashCloseService;
use App\Services\Reports\DailyCashReportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DailyCashReportController extends Controller
{
    public function __construct(
        protected DailyCashReportService $reportService,
        protected DailyCashCloseService $closeService,
    ) {}

    public function index(Request $request): View
    {
        $date = $this->reportService->resolveDate($request);
        $report = $this->reportService->build($date);

        return view('reports.daily-cash', [
            'report' => $report,
            'selectedDate' => $date->format('Y-m-d'),
        ]);
    }

    public function close(CloseDailyCashRequest $request): RedirectResponse
    {
        $date = Carbon::parse($request->validated('date'))->startOfDay();

        $this->closeService->close(
            $date,
            (float) $request->validated('counted_cash'),
            $request->validated('notes'),
        );

        return redirect()
            ->route('reports.daily-cash', ['date' => $date->format('Y-m-d')])
            ->with('success', __('reports.daily_cash_closed'));
    }

    public function export(Request $request): BinaryFileResponse
    {
        $date = $this->reportService->resolveDate($request);
        $report = $this->reportService->build($date);
        $filename = 'daily-cash-report-'.$date->format('Y-m-d').'.xlsx';
        $tempPath = storage_path('app/temp/'.Str::uuid().'.xlsx');

        if (! is_dir(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $writer = new Writer;
        $writer->openToFile($tempPath);

        foreach ($this->reportService->excelRows($report) as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
