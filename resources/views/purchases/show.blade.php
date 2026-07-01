@php
    use App\Enums\PurchaseStatus;
    use App\Services\ProductUnitService;
    $formatMoney = fn ($amount) => 'Rs ' . number_format((float) $amount, 2);
    $unitService = app(ProductUnitService::class);
    $isVoided = $purchase->status === PurchaseStatus::Cancelled;
    $statusBadge = $isVoided ? 'secondary' : match ($purchase->payment_status) {
        'paid' => 'success',
        'partial' => 'warning',
        default => 'danger',
    };
    $statusKey = $isVoided ? 'purchases.voided_status' : match ($purchase->payment_status) {
        'paid' => 'purchases.paid_status',
        'partial' => 'purchases.partial_status',
        default => 'purchases.unpaid_status',
    };
@endphp

<x-erp.layout :title="$purchase->invoice_no">
    <x-erp.page-header
        :title="$purchase->invoice_no"
        :subtitle="bilingual_en('purchases.purchase_date_label').': '.$purchase->purchase_date->format('d M Y')"
    >
        <x-slot:actions>
            @if ($canVoid ?? false)
                <form method="POST" action="{{ route('purchases.void', $purchase) }}" class="d-inline"
                      onsubmit="return confirm(@json(bilingual_en('purchases.void_confirm')));">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-x-circle me-1"></i>
                        <x-erp.bilingual-label key="purchases.void_purchase" />
                    </button>
                </form>
            @endif
            <a href="{{ route('purchases.invoice', $purchase) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                <i class="bi bi-printer me-1"></i>
                <x-erp.bilingual-label key="purchases.a4_invoice" />
            </a>
            <a href="{{ route('purchases.invoice.thermal', $purchase) }}?auto=1" class="btn btn-outline-secondary btn-sm" target="_blank">
                <i class="bi bi-receipt-cutoff me-1"></i>
                <x-erp.bilingual-label key="purchases.thermal" />
            </a>
            <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="purchases.back_to_list" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <x-erp.stat-card label-key="erp.total" :value="$formatMoney($purchase->total_amount)" icon="bi-cash" variant="primary" />
        </div>
        <div class="col-md-3">
            <x-erp.stat-card label-key="purchases.paid" :value="$formatMoney($purchase->paid_amount)" icon="bi-check2-circle" variant="success" />
        </div>
        <div class="col-md-3">
            <x-erp.stat-card label-key="purchases.remaining" :value="$formatMoney($purchase->remaining_amount)" icon="bi-hourglass" variant="warning" />
        </div>
        <div class="col-md-3">
            <x-erp.stat-card label-key="erp.status" :value="bilingual_en($statusKey)" icon="bi-flag" :variant="$statusBadge" />
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <x-erp.card title-key="purchases.products">
                <x-erp.data-table :header-keys="['#', 'erp.product', 'erp.quantity', 'purchases.unit_price', 'purchases.subtotal']">
                    @foreach ($purchase->items as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <span class="fw-semibold">{{ $item->product_name }}</span>
                                @if ($item->product_sku)
                                    <span class="text-muted small d-block">{{ $item->product_sku }}</span>
                                @endif
                            </td>
                            <td class="text-end">
                                {{ $unitService->formatPurchaseLineQuantity(
                                    $item->product,
                                    (float) $item->quantity,
                                    (int) ($item->unit_id ?: $item->product->unit_id),
                                ) }}
                            </td>
                            <td class="text-end">{{ $formatMoney($item->unit_price) }} / {{ $item->unit?->abbreviation ?? $item->product->unit?->abbreviation }}</td>
                            <td class="text-end fw-semibold">{{ $formatMoney($item->subtotal) }}</td>
                        </tr>
                    @endforeach
                </x-erp.data-table>
            </x-erp.card>
        </div>
        <div class="col-lg-4">
            <x-erp.card title-key="purchases.supplier">
                <div class="p-3">
                    <p class="mb-1 fw-semibold">{{ $purchase->supplier?->name }}</p>
                    @if ($purchase->supplier?->company_name)
                        <p class="mb-1 text-muted">{{ $purchase->supplier->company_name }}</p>
                    @endif
                    @if ($purchase->supplier?->phone)
                        <p class="mb-1"><i class="bi bi-telephone me-1"></i>{{ $purchase->supplier->phone }}</p>
                    @endif
                    @if ($purchase->supplier?->address)
                        <p class="mb-0 text-muted small">{{ $purchase->supplier->address }}</p>
                    @endif
                </div>
            </x-erp.card>

            @if ($purchase->supplierPayments->isNotEmpty())
                <x-erp.card title-key="purchases.payment" class="mt-3">
                    <x-erp.data-table :header-keys="['erp.date', 'purchases.method', 'purchases.receipt_no', 'erp.amount']">
                        @foreach ($purchase->supplierPayments as $payment)
                            <tr>
                                <td>{{ $payment->payment_date?->format('d M Y') }}</td>
                                <td>{{ ucfirst($payment->payment_method) }}</td>
                                <td>{{ $payment->reference_no ?? '—' }}</td>
                                <td class="text-end">{{ $formatMoney($payment->amount) }}</td>
                            </tr>
                        @endforeach
                    </x-erp.data-table>
                </x-erp.card>
            @endif

            @if ($purchase->notes)
                <x-erp.card title-key="purchases.notes" class="mt-3">
                    <div class="p-3"><p class="mb-0">{{ $purchase->notes }}</p></div>
                </x-erp.card>
            @endif
        </div>
    </div>
</x-erp.layout>
