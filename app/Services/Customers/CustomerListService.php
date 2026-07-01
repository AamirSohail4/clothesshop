<?php

namespace App\Services\Customers;

use App\Models\Customer;
use App\Services\Sales\WalkInCustomerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CustomerListService
{
    /**
     * @return array<string, mixed>
     */
    public function filters(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search', '')),
            'balance_status' => $request->query('balance_status'),
            'status' => $request->query('status'),
            'sort' => $this->resolveSortColumn($request->query('sort')),
            'dir' => $request->query('dir') === 'asc' ? 'asc' : 'desc',
        ];
    }

    public function query(Request $request): Builder
    {
        $filters = $this->filters($request);

        return Customer::query()
            ->where(fn (Builder $query) => $query
                ->where('phone', '!=', WalkInCustomerService::PHONE)
                ->orWhereNull('phone'))
            ->when($filters['search'] !== '', function (Builder $query) use ($filters) {
                $search = $filters['search'];
                $phoneDigits = preg_replace('/\D+/', '', $search);

                $query->where(function (Builder $inner) use ($search, $phoneDigits) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");

                    if ($phoneDigits !== '') {
                        $inner->orWhereRaw(
                            "REPLACE(REPLACE(REPLACE(REPLACE(phone, '-', ''), ' ', ''), '+', ''), '(', '') LIKE ?",
                            ["%{$phoneDigits}%"]
                        );
                    }
                });
            })
            ->when($filters['balance_status'] === 'due', fn (Builder $query) => $query->where('balance', '>', 0))
            ->when($filters['balance_status'] === 'clear', fn (Builder $query) => $query->where('balance', '=', 0))
            ->when($filters['balance_status'] === 'advance', fn (Builder $query) => $query->where('balance', '<', 0))
            ->when($filters['status'] === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($filters['status'] === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy($filters['sort'], $filters['dir']);
    }

    protected function resolveSortColumn(?string $sort): string
    {
        return in_array($sort, ['name', 'balance', 'credit_limit', 'phone'], true) ? $sort : 'name';
    }
}
