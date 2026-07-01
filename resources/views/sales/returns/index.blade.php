@php
    $formatMoney = fn ($amount) => 'Rs ' . number_format((float) $amount, 0);
@endphp

<x-erp.layout :title="bilingual_en('sales.sale_returns')">
    <x-erp.page-header title-key="sales.sale_returns" subtitle-key="sales.sale_returns_subtitle">
        <x-slot:actions>
            <a href="{{ route('sales.returns.create') }}" class="btn btn-erp-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>
                <x-erp.bilingual-label key="sales.new_return" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card class="mb-3 erp-filter-form">
        <div class="p-3">
            <form method="GET" action="{{ route('sales.returns.index') }}" class="row g-3 align-items-end erp-filter-form">
                <div class="col-lg-3">
                    <x-erp.form-label key="erp.search" for="search" />
                    <input type="text" name="search" id="search" class="form-control" value="{{ $filters['search'] }}"
                           placeholder="{{ bilingual_en('sales.search_return_placeholder') }}">
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="erp.from" for="date_from" />
                    <input type="date" name="date_from" id="date_from" class="form-control" value="{{ $filters['date_from'] }}">
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="erp.to" for="date_to" />
                    <input type="date" name="date_to" id="date_to" class="form-control" value="{{ $filters['date_to'] }}">
                </div>
                <div class="col-lg-3">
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
                <x-erp.filter-actions class="col-lg-2" icon="" />
            </form>
        </div>
    </x-erp.card>

    <x-erp.card>
        <div class="table-responsive">
            <table class="table erp-table erp-report-table align-middle mb-0">
                <thead>
                    <tr>
                        <th><x-erp.bilingual-label key="sales.return_no" /></th>
                        <th><x-erp.bilingual-label key="erp.date" /></th>
                        <th><x-erp.bilingual-label key="sales.sale_invoice" /></th>
                        <th><x-erp.bilingual-label key="sales.customer" /></th>
                        <th><x-erp.bilingual-label key="sales.warehouse" /></th>
                        <th class="text-end"><x-erp.bilingual-label key="erp.total" /></th>
                        <th><x-erp.bilingual-label key="erp.status" /></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($returns as $return)
                        <tr>
                            <td class="fw-semibold">{{ $return->number }}</td>
                            <td>{{ $return->return_date?->format('d M Y') }}</td>
                            <td>{{ $return->sale?->sale_number ?? '—' }}</td>
                            <td>{{ $return->customer?->name ?? bilingual_en('sales.walk_in') }}</td>
                            <td>{{ $return->warehouse?->name ?? '—' }}</td>
                            <td class="text-end">{{ $formatMoney($return->total) }}</td>
                            <td>
                                <x-erp.badge color="success">{{ $return->status->label() }}</x-erp.badge>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('sales.returns.show', $return) }}" class="btn btn-sm btn-outline-secondary">
                                    <x-erp.bilingual-label key="erp.view" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <x-erp.bilingual-label key="sales.no_returns_found" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($returns->hasPages())
            <div class="p-3 border-top">
                {{ $returns->links() }}
            </div>
        @endif
    </x-erp.card>
</x-erp.layout>
