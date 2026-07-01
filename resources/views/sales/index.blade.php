@php
    $formatMoney = fn ($amount) => 'Rs ' . number_format((float) $amount, 0);

    $sortLink = function (string $column) use ($sortColumn, $sortDir) {
        $dir = ($sortColumn === $column && $sortDir === 'asc') ? 'desc' : 'asc';

        return request()->fullUrlWithQuery(['sort' => $column, 'dir' => $dir, 'page' => 1]);
    };

    $sortIcon = function (string $column) use ($sortColumn, $sortDir) {
        if ($sortColumn !== $column) {
            return 'bi-arrow-down-up text-muted';
        }

        return $sortDir === 'asc' ? 'bi-sort-up' : 'bi-sort-down';
    };

    $statusBadgeColor = fn ($status) => match ($status->color()) {
        'success' => 'success',
        'danger' => 'danger',
        'warning' => 'warning',
        'info' => 'info',
        default => 'secondary',
    };

    $hasFilters = collect($filters)->except(['sort', 'dir'])->filter(fn ($value) => filled($value))->isNotEmpty();
    $exportQuery = http_build_query(request()->except('page'));
@endphp

<x-erp.layout :title="bilingual_en('sales.sales_list')">
    <x-erp.page-header title-key="sales.sales_list" subtitle-key="sales.sales_list_subtitle">
        <x-slot:actions>
            <a href="{{ route('sales.export') }}{{ $exportQuery ? '?' . $exportQuery : '' }}"
               class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-download me-1"></i>
                <x-erp.bilingual-label key="erp.export" />
            </a>
            <a href="{{ route('sales.create') }}" class="btn btn-erp-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>
                <x-erp.bilingual-label key="sales.new_sale" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card class="mb-3 sales-list-filters erp-filter-form">
        <div class="p-3">
            <form method="GET" action="{{ route('sales.index') }}" class="row g-3 align-items-end erp-filter-form">
                <input type="hidden" name="sort" value="{{ $sortColumn }}">
                <input type="hidden" name="dir" value="{{ $sortDir }}">

                <div class="col-lg-3 col-md-6">
                    <x-erp.form-label key="erp.search" for="search" />
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" id="search" class="form-control"
                               value="{{ $filters['search'] }}"
                               placeholder="{{ bilingual_en('sales.search_placeholder') }}">
                    </div>
                </div>

                <div class="col-lg-2 col-md-3 col-6">
                    <x-erp.form-label key="erp.from" for="date_from" />
                    <input type="date" name="date_from" id="date_from" class="form-control" value="{{ $filters['date_from'] }}">
                </div>

                <div class="col-lg-2 col-md-3 col-6">
                    <x-erp.form-label key="erp.to" for="date_to" />
                    <input type="date" name="date_to" id="date_to" class="form-control" value="{{ $filters['date_to'] }}">
                </div>

                <div class="col-lg-2 col-md-6">
                    <x-erp.form-label key="sales.customer" for="customer_id" />
                    <select name="customer_id" id="customer_id" class="form-select">
                        <option value="">{{ bilingual_en('sales.all_customers') }}</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) $filters['customer_id'] === (string) $customer->id)>
                                {{ $customer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <x-erp.form-label key="erp.status" for="status" />
                    <select name="status" id="status" class="form-select">
                        <option value="">{{ bilingual_en('sales.all_statuses') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <x-erp.filter-actions
                    :show-reset="$hasFilters"
                    :reset-url="route('sales.index')"
                    class="col-lg-1 col-md-6"
                />
            </form>
        </div>
    </x-erp.card>

    <x-erp.card>
        <div class="sales-list-toolbar d-flex flex-wrap justify-content-between align-items-center px-3 py-2 border-bottom">
            <span class="text-muted small">
                @if ($sales->total() > 0)
                    {{ bilingual_en('sales.showing_sales', [
                        'from' => $sales->firstItem(),
                        'to' => $sales->lastItem(),
                        'total' => $sales->total(),
                    ]) }}
                @else
                    <x-erp.bilingual-label key="sales.no_sales_found" tag="span" />
                @endif
            </span>
            <span class="text-muted small">{{ bilingual_en('sales.per_page', ['count' => $sales->perPage()]) }}</span>
        </div>

        <div class="table-responsive">
            <table class="table erp-table align-middle mb-0 sales-list-table">
                <thead>
                    <tr>
                        <th>
                            <a href="{{ $sortLink('sale_date') }}" class="text-decoration-none text-reset">
                                <x-erp.bilingual-label key="erp.date" tag="span" inline />
                                <i class="bi {{ $sortIcon('sale_date') }}"></i>
                            </a>
                        </th>
                        <th><x-erp.bilingual-label key="sales.customer" /></th>
                        <th><x-erp.bilingual-label key="erp.status" /></th>
                        <th>
                            <a href="{{ $sortLink('sale_number') }}" class="text-decoration-none text-reset">
                                <x-erp.bilingual-label key="sales.invoice" tag="span" inline />
                                <i class="bi {{ $sortIcon('sale_number') }}"></i>
                            </a>
                        </th>
                        <th class="text-end">
                            <a href="{{ $sortLink('grand_total') }}" class="text-decoration-none text-reset">
                                <x-erp.bilingual-label key="sales.amount" tag="span" inline />
                                <i class="bi {{ $sortIcon('grand_total') }}"></i>
                            </a>
                        </th>
                        <th class="text-end">
                            <a href="{{ $sortLink('paid_amount') }}" class="text-decoration-none text-reset">
                                <x-erp.bilingual-label key="sales.paid_amount" tag="span" inline />
                                <i class="bi {{ $sortIcon('paid_amount') }}"></i>
                            </a>
                        </th>
                        <th class="text-end">
                            <a href="{{ $sortLink('balance_due') }}" class="text-decoration-none text-reset">
                                <x-erp.bilingual-label key="sales.remaining" tag="span" inline />
                                <i class="bi {{ $sortIcon('balance_due') }}"></i>
                            </a>
                        </th>
                        <th class="text-end sales-list-actions-col"><x-erp.bilingual-label key="sales.actions" /></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sales as $sale)
                        <tr>
                            <td class="text-nowrap">{{ $sale->sale_date?->format('d M Y') }}</td>
                            <td>{{ $sale->customer?->name ?? bilingual_en('sales.walk_in') }}</td>
                            <td>
                                <x-erp.badge :color="$statusBadgeColor($sale->status)">
                                    {{ $sale->status->label() }}
                                </x-erp.badge>
                            </td>
                            <td>
                                <a href="{{ route('sales.show', $sale) }}" class="text-decoration-none fw-semibold">
                                    {{ $sale->sale_number }}
                                </a>
                            </td>
                            <td class="text-end">{{ $formatMoney($sale->grand_total) }}</td>
                            <td class="text-end">{{ $formatMoney($sale->paid_amount) }}</td>
                            <td class="text-end {{ (float) $sale->balance_due > 0 ? 'text-danger fw-semibold' : '' }}">
                                {{ $formatMoney($sale->balance_due) }}
                            </td>
                            <td class="text-end sales-list-actions-col">
                                <div class="dropdown sales-list-actions">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                            type="button"
                                            data-bs-toggle="dropdown"
                                            aria-expanded="false">
                                        <x-erp.bilingual-label key="sales.actions" />
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <a class="dropdown-item" href="{{ route('sales.show', $sale) }}">
                                                <i class="bi bi-eye me-2"></i>
                                                <x-erp.bilingual-label key="erp.view" inline />
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('sales.invoice', $sale) }}" target="_blank">
                                                <i class="bi bi-printer me-2"></i>
                                                <x-erp.bilingual-label key="sales.a4_invoice" inline />
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('sales.invoice.thermal', $sale) }}?auto=1" target="_blank">
                                                <i class="bi bi-receipt-cutoff me-2"></i>
                                                <x-erp.bilingual-label key="sales.thermal_invoice" inline />
                                            </a>
                                        </li>
                                        <li>
                                            @if (auth()->user()?->isAdmin() && $sale->status !== \App\Enums\SaleStatus::Cancelled)
                                                <a class="dropdown-item" href="{{ route('sales.edit', $sale) }}">
                                                    <i class="bi bi-pencil me-2"></i>
                                                    <x-erp.bilingual-label key="erp.edit" inline />
                                                </a>
                                            @else
                                                <span class="dropdown-item text-muted">
                                                    <i class="bi bi-pencil me-2"></i>
                                                    <x-erp.bilingual-label key="erp.edit" inline />
                                                    <small class="d-block ms-4"><x-erp.bilingual-label key="sales.admin_only" inline /></small>
                                                </span>
                                            @endif
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        @if (auth()->user()?->canDeleteSales())
                                            <li>
                                                <form method="POST"
                                                      action="{{ route('sales.destroy', $sale) }}"
                                                      onsubmit="return confirm(@json(bilingual_en('sales.delete_sale_confirm', ['number' => $sale->sale_number])));">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="bi bi-trash me-2"></i>
                                                        <x-erp.bilingual-label key="erp.delete" inline />
                                                    </button>
                                                </form>
                                            </li>
                                        @else
                                            <li>
                                                <span class="dropdown-item text-muted">
                                                    <i class="bi bi-trash me-2"></i>
                                                    <x-erp.bilingual-label key="erp.delete" inline />
                                                    <small class="d-block ms-4"><x-erp.bilingual-label key="sales.admin_only" inline /></small>
                                                </span>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-receipt fs-3 d-block mb-2"></i>
                                <x-erp.bilingual-label key="sales.no_sales_match_filters" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sales->hasPages())
            <div class="p-3 border-top">
                {{ $sales->links() }}
            </div>
        @endif
    </x-erp.card>
</x-erp.layout>
