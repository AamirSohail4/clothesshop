<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Services\Sales\DailySalesReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DailySalesReportController extends Controller
{
    public function __construct(
        protected DailySalesReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $date = $this->reportService->resolveDate($request);
        $report = $this->reportService->build($date);

        return view('sales.daily-report', [
            'report' => $report,
            'selectedDate' => $date->format('Y-m-d'),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $date = $this->reportService->resolveDate($request);
        $report = $this->reportService->build($date);
        $filename = 'daily-sales-report-'.$date->format('Y-m-d').'.xlsx';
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
