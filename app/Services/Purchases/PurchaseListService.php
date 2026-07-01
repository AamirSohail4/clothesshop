<?php

namespace App\Services\Purchases;

use App\Models\Purchase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PurchaseListService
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
            'supplier_id' => $request->query('supplier_id'),
            'payment_status' => $request->query('payment_status'),
            'sort' => $this->resolveSortColumn($request->query('sort')),
            'dir' => $request->query('dir') === 'asc' ? 'asc' : 'desc',
        ];
    }

    public function query(Request $request): Builder
    {
        $filters = $this->filters($request);

        return Purchase::query()
            ->with(['supplier:id,name,company_name', 'warehouse:id,name'])
            ->when($filters['search'] !== '', function (Builder $query) use ($filters) {
                $search = $filters['search'];
                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('invoice_no', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn (Builder $supplier) => $supplier
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('company_name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['date_from'], fn (Builder $query) => $query->whereDate('purchase_date', '>=', $filters['date_from']))
            ->when($filters['date_to'], fn (Builder $query) => $query->whereDate('purchase_date', '<=', $filters['date_to']))
            ->when($filters['supplier_id'], fn (Builder $query) => $query->where('supplier_id', $filters['supplier_id']))
            ->when($filters['payment_status'], fn (Builder $query) => $query->where('payment_status', $filters['payment_status']))
            ->orderBy($filters['sort'], $filters['dir']);
    }

    /**
     * @return list<array<int, string>>
     */
    public function csvRows(Collection $purchases): array
    {
        $rows = [[
            'Invoice',
            'Date',
            'Supplier',
            'Total',
            'Paid',
            'Remaining',
            'Payment Status',
        ]];

        foreach ($purchases as $purchase) {
            $rows[] = [
                $purchase->invoice_no,
                $purchase->purchase_date?->format('Y-m-d') ?? '',
                $purchase->supplier?->name ?? '',
                number_format((float) $purchase->total_amount, 2, '.', ''),
                number_format((float) $purchase->paid_amount, 2, '.', ''),
                number_format((float) $purchase->remaining_amount, 2, '.', ''),
                $purchase->payment_status,
            ];
        }

        return $rows;
    }

    protected function resolveSortColumn(?string $sort): string
    {
        return in_array($sort, [
            'invoice_no',
            'purchase_date',
            'total_amount',
            'paid_amount',
            'remaining_amount',
            'payment_status',
        ], true) ? $sort : 'purchase_date';
    }
}
