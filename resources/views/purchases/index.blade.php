@php
    use App\Enums\PurchaseStatus;
    $formatMoney = fn ($amount) => 'Rs ' . number_format((float) $amount, 0);
    $exportQuery = http_build_query(request()->except('page'));
    $statusBadge = fn ($status) => match ($status) {
        'paid' => 'success',
        'partial' => 'warning',
        default => 'danger',
    };
    $statusKey = fn ($status) => match ($status) {
        'paid' => 'purchases.paid_status',
        'partial' => 'purchases.partial_status',
        default => 'purchases.unpaid_status',
    };
@endphp

<x-erp.layout :title="bilingual_en('menu.purchases')">
    <x-erp.page-header title-key="purchases.purchase_list" subtitle-key="purchases.purchase_list_subtitle">
        <x-slot:actions>
            <a href="{{ route('purchases.export') }}{{ $exportQuery ? '?'.$exportQuery : '' }}"
               class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-download me-1"></i>
                <x-erp.bilingual-label key="erp.export" />
            </a>
            @if (auth()->user()?->canManagePurchases())
                <a href="{{ route('purchases.create') }}" class="btn btn-erp-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>
                    <x-erp.bilingual-label key="purchases.new_purchase" />
                </a>
            @endif
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card class="mb-3 erp-filter-form">
        <div class="p-3">
            <form method="GET" class="row g-3 align-items-end erp-filter-form">
                <div class="col-lg-3">
                    <x-erp.form-label key="erp.search" for="search" />
                    <input type="text" name="search" id="search" class="form-control" value="{{ $filters['search'] }}"
                           placeholder="{{ bilingual_en('purchases.search_placeholder') }}">
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="erp.from" for="date_from" />
                    <input type="date" name="date_from" id="date_from" class="form-control" value="{{ $filters['date_from'] }}">
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="erp.to" for="date_to" />
                    <input type="date" name="date_to" id="date_to" class="form-control" value="{{ $filters['date_to'] }}">
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="purchases.supplier" for="supplier_id" />
                    <select name="supplier_id" id="supplier_id" class="form-select">
                        <option value="">{{ bilingual_en('erp.all') }}</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) $filters['supplier_id'] === (string) $supplier->id)>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="purchases.payment_status" for="payment_status" />
                    <select name="payment_status" id="payment_status" class="form-select">
                        <option value="">{{ bilingual_en('erp.all') }}</option>
                        @foreach (['paid', 'partial', 'unpaid'] as $status)
                            <option value="{{ $status }}" @selected($filters['payment_status'] === $status)>
                                {{ bilingual_en($statusKey($status)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <x-erp.filter-actions class="col-lg-2 col-md-6" icon="" />
            </form>
        </div>
    </x-erp.card>

    <x-erp.card>
        <div class="table-responsive">
            <table class="table erp-table erp-report-table align-middle mb-0">
                <thead>
                    <tr>
                        @foreach (['purchases.invoice', 'erp.date', 'purchases.supplier', 'erp.total', 'purchases.paid', 'purchases.remaining', 'erp.status'] as $headerKey)
                            <th @class(['text-end' => in_array($headerKey, ['erp.total', 'purchases.paid', 'purchases.remaining'])])>
                                <x-erp.bilingual-label :key="$headerKey" />
                            </th>
                        @endforeach
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td>
                                <a href="{{ route('purchases.show', $purchase) }}" class="fw-semibold text-decoration-none">
                                    {{ $purchase->invoice_no }}
                                </a>
                            </td>
                            <td>{{ $purchase->purchase_date?->format('d M Y') }}</td>
                            <td>{{ $purchase->supplier?->name }}</td>
                            <td class="text-end">{{ $formatMoney($purchase->total_amount) }}</td>
                            <td class="text-end">{{ $formatMoney($purchase->paid_amount) }}</td>
                            <td class="text-end {{ (float) $purchase->remaining_amount > 0 ? 'text-danger fw-semibold' : '' }}">
                                {{ $formatMoney($purchase->remaining_amount) }}
                            </td>
                            <td>
                                @if ($purchase->status === PurchaseStatus::Cancelled)
                                    <x-erp.badge color="secondary">
                                        <x-erp.bilingual-label key="purchases.voided_status" />
                                    </x-erp.badge>
                                @else
                                    <x-erp.badge :color="$statusBadge($purchase->payment_status)">
                                        <x-erp.bilingual-label :key="$statusKey($purchase->payment_status)" />
                                    </x-erp.badge>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('purchases.invoice', $purchase) }}" class="btn btn-sm btn-outline-secondary" title="{{ bilingual_en('purchases.a4_invoice') }}" target="_blank">
                                    <i class="bi bi-printer"></i>
                                </a>
                                <a href="{{ route('purchases.invoice.thermal', $purchase) }}?auto=1" class="btn btn-sm btn-outline-secondary" title="{{ bilingual_en('purchases.thermal') }}" target="_blank">
                                    <i class="bi bi-receipt-cutoff"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-5"><x-erp.bilingual-label key="purchases.no_purchases_found" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($purchases->hasPages())
            <div class="p-3 border-top">{{ $purchases->links() }}</div>
        @endif
    </x-erp.card>
</x-erp.layout>
