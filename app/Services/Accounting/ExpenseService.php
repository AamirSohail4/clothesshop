<?php

namespace App\Services\Accounting;

use App\Models\Expense;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ExpenseService
{
    public function __construct(
        protected AccountingService $accountingService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(array $data): Expense
    {
        return DB::transaction(function () use ($data) {
            $expense = Expense::query()->create([
                'expense_date' => $data['expense_date'],
                'amount' => round((float) $data['amount'], 2),
                'category' => $data['category'],
                'payment_method' => $data['payment_method'] ?? 'cash',
                'description' => $data['description'],
                'reference_number' => $data['reference_number'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $this->accountingService->recordExpense($expense);

            return $expense;
        });
    }

    /**
     * @return list<string>
     */
    public function categories(): array
    {
        return [
            'Rent',
            'Utilities',
            'Salaries',
            'Transport',
            'Maintenance',
            'Office Supplies',
            'Miscellaneous',
        ];
    }
}
