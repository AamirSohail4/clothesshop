<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\StoreExpenseRequest;
use App\Models\Expense;
use App\Services\Accounting\ExpenseListService;
use App\Services\Accounting\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ExpenseController extends Controller
{
    public function __construct(
        protected ExpenseService $expenseService,
        protected ExpenseListService $expenseListService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->expenseListService->filters($request);

        $expenses = $this->expenseListService->query($request)
            ->paginate(15)
            ->withQueryString();

        return view('accounting.expenses.index', [
            'expenses' => $expenses,
            'filters' => $filters,
            'categories' => $this->expenseListService->categoryOptions(),
            'filteredTotal' => $this->expenseListService->filteredTotal($request),
            'sortColumn' => $filters['sort'],
            'sortDir' => $filters['dir'],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $expenses = $this->expenseListService->query($request)->get();
        $rows = $this->expenseListService->csvRows($expenses);
        $filename = 'expenses-export-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Expense $expense): View
    {
        $expense->load('creator');

        return view('accounting.expenses.show', compact('expense'));
    }

    public function create(): View
    {
        return view('accounting.expenses.create', [
            'categories' => $this->expenseService->categories(),
        ]);
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        try {
            $expense = $this->expenseService->record($request->validated());
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', __('expenses.store_failed'));
        }

        return redirect()
            ->route('expenses.show', $expense)
            ->with('success', __('expenses.recorded_success'));
    }
}
