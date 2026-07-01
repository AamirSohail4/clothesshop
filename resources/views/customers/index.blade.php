@php
    $formatMoney = fn ($amount) => 'Rs '.number_format((float) $amount, 0);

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

    $showingRange = $customers->total() > 0
        ? bilingual('customers.showing_range', replace: [
            'from' => $customers->firstItem(),
            'to' => $customers->lastItem(),
            'total' => $customers->total(),
        ])
        : null;
@endphp

<x-erp.layout :title="bilingual_en('customers.title')">
    <x-erp.page-header title-key="customers.title" subtitle-key="customers.subtitle">
        <x-slot:actions>
            <a href="{{ route('customers.payments.create') }}" class="btn btn-success btn-sm">
                <i class="bi bi-cash-coin me-1"></i>
                <x-erp.bilingual-label key="customers.receive_payment" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card class="mb-3 sales-list-filters erp-filter-form">
        <div class="p-3">
            <form method="GET" action="{{ route('customers.index') }}" class="row g-3 align-items-end erp-filter-form">
                <input type="hidden" name="sort" value="{{ $sortColumn }}">
                <input type="hidden" name="dir" value="{{ $sortDir }}">

                <div class="col-lg-4 col-md-6">
                    <x-erp.form-label key="erp.search" for="search" />
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" id="search" class="form-control"
                               value="{{ $filters['search'] }}"
                               placeholder="{{ bilingual_en('customers.search_placeholder') }}">
                    </div>
                </div>

                <div class="col-lg-2 col-md-6">
                    <x-erp.form-label key="customers.remaining_balance" for="balance_status" />
                    <select name="balance_status" id="balance_status" class="form-select">
                        <option value="">{{ bilingual_en('erp.all') }}</option>
                        <option value="due" @selected($filters['balance_status'] === 'due')>{{ bilingual_en('customers.balance_due') }}</option>
                        <option value="clear" @selected($filters['balance_status'] === 'clear')>{{ bilingual_en('customers.balance_clear') }}</option>
                        <option value="advance" @selected($filters['balance_status'] === 'advance')>{{ bilingual_en('customers.balance_advance') }}</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <x-erp.form-label key="erp.status" for="status" />
                    <select name="status" id="status" class="form-select">
                        <option value="">{{ bilingual_en('erp.all') }}</option>
                        <option value="active" @selected($filters['status'] === 'active')>{{ bilingual_en('customers.active') }}</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>{{ bilingual_en('customers.inactive') }}</option>
                    </select>
                </div>

                <x-erp.filter-actions
                    :show-reset="$hasFilters"
                    :reset-url="route('customers.index')"
                    class="col-lg-2 col-md-6"
                />
            </form>
        </div>
    </x-erp.card>

    <x-erp.card title-key="customers.all_customers">
        <div class="d-flex flex-wrap justify-content-between align-items-center px-3 py-2 border-bottom">
            <span class="text-muted small">
                @if ($showingRange)
                    <x-erp.bilingual-label :en="$showingRange['en']" :ur="$showingRange['ur']" />
                @else
                    <x-erp.bilingual-label key="customers.no_customers_found" />
                @endif
            </span>
        </div>

        <div class="table-responsive">
            <table class="table erp-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>
                            <a href="{{ $sortLink('name') }}" class="text-decoration-none text-reset">
                                <x-erp.bilingual-label key="erp.name" inline />
                                <i class="bi {{ $sortIcon('name') }}"></i>
                            </a>
                        </th>
                        <th>
                            <a href="{{ $sortLink('phone') }}" class="text-decoration-none text-reset">
                                <x-erp.bilingual-label key="erp.phone" inline />
                                <i class="bi {{ $sortIcon('phone') }}"></i>
                            </a>
                        </th>
                        <th class="text-end">
                            <a href="{{ $sortLink('balance') }}" class="text-decoration-none text-reset">
                                <x-erp.bilingual-label key="customers.remaining_balance" inline />
                                <i class="bi {{ $sortIcon('balance') }}"></i>
                            </a>
                        </th>
                        <th class="text-end">
                            <a href="{{ $sortLink('credit_limit') }}" class="text-decoration-none text-reset">
                                <x-erp.bilingual-label key="customers.credit_limit" inline />
                                <i class="bi {{ $sortIcon('credit_limit') }}"></i>
                            </a>
                        </th>
                        <th class="text-end">
                            <x-erp.bilingual-label key="erp.actions" />
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td class="fw-semibold">
                                <a href="{{ route('customers.show', $customer) }}" class="text-decoration-none">{{ $customer->name }}</a>
                                @unless ($customer->is_active)
                                    <x-erp.badge color="secondary" class="ms-1">
                                        <x-erp.bilingual-label key="customers.inactive" />
                                    </x-erp.badge>
                                @endunless
                            </td>
                            <td>{{ $customer->phone ?? '—' }}</td>
                            <td class="text-end {{ (float) $customer->balance > 0 ? 'text-warning fw-semibold' : ((float) $customer->balance < 0 ? 'text-info' : '') }}">
                                {{ $formatMoney($customer->balance) }}
                            </td>
                            <td class="text-end">{{ $formatMoney($customer->credit_limit) }}</td>
                            <td class="text-end">
                                <div class="d-flex flex-wrap gap-1 justify-content-end">
                                    <a href="{{ route('customers.khata', $customer) }}" class="btn btn-outline-secondary btn-sm" title="{{ bilingual_en('customers.khata_tooltip') }}">
                                        <i class="bi bi-journal-text"></i>
                                    </a>
                                    <a href="{{ route('customers.payments.create', ['customer_id' => $customer->id]) }}" class="btn btn-outline-success btn-sm" title="{{ bilingual_en('customers.receive_payment') }}">
                                        <i class="bi bi-cash-coin"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                <x-erp.bilingual-label :key="$hasFilters ? 'customers.no_customers_match' : 'customers.no_customers_found'" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($customers->hasPages())
            <div class="p-3 border-top">{{ $customers->links() }}</div>
        @endif
    </x-erp.card>
</x-erp.layout>
