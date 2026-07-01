<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\ReportDateRangeService;
use App\Services\Reports\ReportsHubService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportsHubController extends Controller
{
    public function __construct(
        protected ReportDateRangeService $dateRange,
        protected ReportsHubService $hubService,
    ) {}

    public function index(Request $request): View
    {
        $range = $this->dateRange->resolve($request);

        return view('reports.index', [
            'range' => $range,
            'presets' => $this->dateRange->presets(),
            'snapshot' => $this->hubService->snapshot($range['date_from'], $range['date_to']),
        ]);
    }
}
