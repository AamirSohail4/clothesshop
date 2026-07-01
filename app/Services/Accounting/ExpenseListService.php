<?php

namespace App\Services\Accounting;

use App\Models\Expense;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ExpenseListService
{
    public function __construct(
        protected ExpenseService $expenseService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function filters(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search', '')),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'category' => $request->query('category'),
            'payment_method' => $request->query('payment_method'),
            'sort' => $this->resolveSortColumn($request->query('sort')),
            'dir' => $request->query('dir') === 'asc' ? 'asc' : 'desc',
        ];
    }

    public function query(Request $request): Builder
    {
        $filters = $this->filters($request);

        return Expense::query()
            ->with(['creator:id,name'])
            ->when($filters['search'] !== '', function (Builder $query) use ($filters) {
                $search = $filters['search'];
                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('description', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->when($filters['date_from'], fn (Builder $query) => $query->whereDate('expense_date', '>=', $filters['date_from']))
            ->when($filters['date_to'], fn (Builder $query) => $query->whereDate('expense_date', '<=', $filters['date_to']))
            ->when($filters['category'], fn (Builder $query) => $query->where('category', $filters['category']))
            ->when($filters['payment_method'], fn (Builder $query) => $query->where('payment_method', $filters['payment_method']))
            ->orderBy($filters['sort'], $filters['dir']);
    }

    public function filteredTotal(Request $request): float
    {
        return round((float) $this->query($request)->sum('amount'), 2);
    }

    /**
     * @return list<string>
     */
    public function categoryOptions(): array
    {
        $fromDb = Expense::query()
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->filter()
            ->values()
            ->all();

        return array_values(array_unique([...$this->expenseService->categories(), ...$fromDb]));
    }

    /**
     * @return list<array<int, string>>
     */
    public function csvRows(Collection $expenses): array
    {
        $rows = [[
            'Date',
            'Category',
            'Description',
            'Amount',
            'Payment Method',
            'Reference',
            'Recorded By',
        ]];

        foreach ($expenses as $expense) {
            $rows[] = [
                $expense->expense_date?->format('Y-m-d') ?? '',
                $expense->category,
                $expense->description,
                number_format((float) $expense->amount, 2, '.', ''),
                $expense->payment_method,
                $expense->reference_number ?? '',
                $expense->creator?->name ?? '',
            ];
        }

        return $rows;
    }

    protected function resolveSortColumn(?string $sort): string
    {
        return in_array($sort, [
            'expense_date',
            'amount',
            'category',
            'payment_method',
            'description',
        ], true) ? $sort : 'expense_date';
    }
}
