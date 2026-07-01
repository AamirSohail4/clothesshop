@php
    $formatMoney = fn ($amount) => 'Rs '.number_format((float) $amount, 0);
    $exportQuery = http_build_query(request()->except('page'));

    $hasFilters = collect($filters)->except(['sort', 'dir'])->filter(fn ($value) => filled($value))->isNotEmpty();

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

    $paymentMethodKey = fn (?string $method) => match ($method) {
        'bank' => 'expenses.bank',
        'cheque' => 'expenses.cheque',
        default => 'expenses.cash',
    };

    $showingRange = $expenses->total() > 0
        ? bilingual('expenses.showing_range', replace: [
            'from' => $expenses->firstItem(),
            'to' => $expenses->lastItem(),
            'total' => $expenses->total(),
        ])
        : null;
@endphp

<x-erp.layout :title="bilingual_en('expenses.expense_list')">
    <x-erp.page-header title-key="expenses.expense_list" subtitle-key="expenses.expense_list_subtitle">
        <x-slot:actions>
            <a href="{{ route('expenses.export') }}{{ $exportQuery ? '?'.$exportQuery : '' }}"
               class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-download me-1"></i>
                <x-erp.bilingual-label key="erp.export" />
            </a>
            <a href="{{ route('expenses.create') }}" class="btn btn-erp-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>
                <x-erp.bilingual-label key="expenses.record_expense" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <x-erp.stat-card label-key="expenses.filtered_total" :value="$formatMoney($filteredTotal)" icon="bi-cash-stack" variant="danger" />
        </div>
        <div class="col-md-4">
            <x-erp.stat-card label-key="expenses.total_entries" :value="(string) $expenses->total()" icon="bi-receipt" variant="primary" />
        </div>
    </div>

    <x-erp.card class="mb-3 erp-filter-form">
        <div class="p-3">
            <form method="GET" action="{{ route('expenses.index') }}" class="row g-3 align-items-end erp-filter-form">
                <input type="hidden" name="sort" value="{{ $sortColumn }}">
                <input type="hidden" name="dir" value="{{ $sortDir }}">

                <div class="col-lg-3 col-md-6">
                    <x-erp.form-label key="erp.search" for="search" />
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" id="search" class="form-control"
                               value="{{ $filters['search'] }}"
                               placeholder="{{ bilingual_en('expenses.search_placeholder') }}">
                    </div>
                </div>

                <div class="col-lg-2 col-md-6">
                    <x-erp.form-label key="erp.from" for="date_from" />
                    <input type="date" name="date_from" id="date_from" class="form-control" value="{{ $filters['date_from'] }}">
                </div>

                <div class="col-lg-2 col-md-6">
                    <x-erp.form-label key="erp.to" for="date_to" />
                    <input type="date" name="date_to" id="date_to" class="form-control" value="{{ $filters['date_to'] }}">
                </div>

                <div class="col-lg-2 col-md-6">
                    <x-erp.form-label key="expenses.category" for="category" />
                    <select name="category" id="category" class="form-select">
                        <option value="">{{ bilingual_en('erp.all') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <x-erp.form-label key="expenses.payment_method" for="payment_method" />
                    <select name="payment_method" id="payment_method" class="form-select">
                        <option value="">{{ bilingual_en('erp.all') }}</option>
                        @foreach (['cash', 'bank', 'cheque'] as $method)
                            <option value="{{ $method }}" @selected($filters['payment_method'] === $method)>
                                {{ bilingual_en($paymentMethodKey($method)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <x-erp.filter-actions
                    :show-reset="$hasFilters"
                    :reset-url="route('expenses.index')"
                    class="col-lg-1 col-md-6"
                    icon=""
                />
            </form>
        </div>
    </x-erp.card>

    <x-erp.card>
        <div class="d-flex flex-wrap justify-content-between align-items-center px-3 py-2 border-bottom">
            <span class="text-muted small">
                @if ($showingRange)
                    <x-erp.bilingual-label :en="$showingRange['en']" :ur="$showingRange['ur']" />
                @else
                    <x-erp.bilingual-label key="expenses.no_expenses_found" />
                @endif
            </span>
        </div>

        <div class="table-responsive">
            <table class="table erp-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>
                            <a href="{{ $sortLink('expense_date') }}" class="text-decoration-none text-reset d-inline-flex align-items-center gap-1">
                                <x-erp.bilingual-label key="expenses.date" inline />
                                <i class="bi {{ $sortIcon('expense_date') }}"></i>
                            </a>
                        </th>
                        <th>
                            <a href="{{ $sortLink('category') }}" class="text-decoration-none text-reset d-inline-flex align-items-center gap-1">
                                <x-erp.bilingual-label key="expenses.category" inline />
                                <i class="bi {{ $sortIcon('category') }}"></i>
                            </a>
                        </th>
                        <th>
                            <a href="{{ $sortLink('description') }}" class="text-decoration-none text-reset d-inline-flex align-items-center gap-1">
                                <x-erp.bilingual-label key="expenses.description" inline />
                                <i class="bi {{ $sortIcon('description') }}"></i>
                            </a>
                        </th>
                        <th class="text-end">
                            <a href="{{ $sortLink('amount') }}" class="text-decoration-none text-reset d-inline-flex align-items-center gap-1 justify-content-end">
                                <x-erp.bilingual-label key="erp.amount" inline />
                                <i class="bi {{ $sortIcon('amount') }}"></i>
                            </a>
                        </th>
                        <th>
                            <a href="{{ $sortLink('payment_method') }}" class="text-decoration-none text-reset d-inline-flex align-items-center gap-1">
                                <x-erp.bilingual-label key="expenses.payment_method" inline />
                                <i class="bi {{ $sortIcon('payment_method') }}"></i>
                            </a>
                        </th>
                        <th><x-erp.bilingual-label key="expenses.reference_number" /></th>
                        <th><x-erp.bilingual-label key="expenses.recorded_by" /></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($expenses as $expense)
                        <tr>
                            <td>
                                <a href="{{ route('expenses.show', $expense) }}" class="fw-semibold text-decoration-none">
                                    {{ $expense->expense_date?->format('d M Y') }}
                                </a>
                            </td>
                            <td>{{ $expense->category }}</td>
                            <td>{{ Str::limit($expense->description, 60) }}</td>
                            <td class="text-end fw-semibold text-danger">{{ $formatMoney($expense->amount) }}</td>
                            <td>
                                <x-erp.badge :color="$expense->payment_method === 'cash' ? 'success' : 'primary'">
                                    <x-erp.bilingual-label :key="$paymentMethodKey($expense->payment_method)" inline />
                                </x-erp.badge>
                            </td>
                            <td>{{ $expense->reference_number ?: '—' }}</td>
                            <td>{{ $expense->creator?->name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <x-erp.bilingual-label key="expenses.no_expenses_found" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($expenses->isNotEmpty())
                    <tfoot>
                        <tr class="table-light fw-semibold">
                            <td colspan="3" class="text-end">
                                <x-erp.bilingual-label key="expenses.page_total" />
                            </td>
                            <td class="text-end text-danger">
                                {{ $formatMoney($expenses->sum('amount')) }}
                            </td>
                            <td colspan="3"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        @if ($expenses->hasPages())
            <div class="p-3 border-top">{{ $expenses->links() }}</div>
        @endif
    </x-erp.card>
</x-erp.layout>
