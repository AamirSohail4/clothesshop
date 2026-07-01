<?php

namespace App\Services\Sales;

use App\Models\Sale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class SalesListService
{
    /**
     * @return array<string, mixed>
     */
    public function filters(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search', '')),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'customer_id' => $request->query('customer_id'),
            'status' => $request->query('status'),
            'sort' => $this->resolveSortColumn($request->query('sort')),
            'dir' => $request->query('dir') === 'asc' ? 'asc' : 'desc',
        ];
    }

    public function query(Request $request): Builder
    {
        $filters = $this->filters($request);

        return Sale::query()
            ->with(['customer:id,name', 'warehouse:id,name'])
            ->when($filters['search'] !== '', function (Builder $query) use ($filters) {
                $search = $filters['search'];
                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('sale_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn (Builder $customer) => $customer->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['date_from'], fn (Builder $query) => $query->whereDate('sale_date', '>=', $filters['date_from']))
            ->when($filters['date_to'], fn (Builder $query) => $query->whereDate('sale_date', '<=', $filters['date_to']))
            ->when($filters['customer_id'], fn (Builder $query) => $query->where('customer_id', $filters['customer_id']))
            ->when($filters['status'], fn (Builder $query) => $query->where('status', $filters['status']))
            ->orderBy($filters['sort'], $filters['dir']);
    }

    /**
     * @return list<array<int, string>>
     */
    public function csvRows(Collection $sales): array
    {
        $rows = [[
            'Invoice',
            'Date',
            'Customer',
            'Status',
            'Payment Mode',
            'Amount',
            'Paid',
            'Remaining',
            'Warehouse',
        ]];

        foreach ($sales as $sale) {
            $rows[] = [
                $sale->sale_number,
                $sale->sale_date?->format('Y-m-d') ?? '',
                $sale->customer?->name ?? 'Walk-in',
                $sale->status->label(),
                $sale->payment_mode->label(),
                number_format((float) $sale->grand_total, 2, '.', ''),
                number_format((float) $sale->paid_amount, 2, '.', ''),
                number_format((float) $sale->balance_due, 2, '.', ''),
                $sale->warehouse?->name ?? '',
            ];
        }

        return $rows;
    }

    protected function resolveSortColumn(?string $sort): string
    {
        return in_array($sort, [
            'sale_number',
            'sale_date',
            'grand_total',
            'paid_amount',
            'balance_due',
            'status',
        ], true) ? $sort : 'sale_date';
    }
}
