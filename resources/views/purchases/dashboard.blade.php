@php $formatMoney = fn ($a) => 'Rs '.number_format((float) $a, 0); @endphp

<x-erp.layout :title="bilingual_en('purchases.dashboard')">
    <x-erp.page-header title-key="purchases.dashboard" subtitle-key="purchases.dashboard_subtitle">
        <x-slot:actions>
            <a href="{{ route('purchases.create') }}" class="btn btn-erp-primary btn-sm">
                <x-erp.bilingual-label key="purchases.new_purchase" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="purchases.this_month" :value="$formatMoney($stats['month_total'])" icon="bi-bag" variant="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="purchases.purchases_month" :value="number_format($stats['month_count'])" icon="bi-receipt" variant="info" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="purchases.outstanding" :value="$formatMoney($stats['outstanding'])" icon="bi-hourglass" variant="warning" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="purchases.suppliers" :value="number_format($stats['suppliers'])" icon="bi-building" variant="success" /></div>
    </div>

    <x-erp.card title-key="purchases.recent_purchases">
        <x-erp.data-table :header-keys="['purchases.invoice', 'purchases.supplier', 'erp.date', 'erp.total']" empty-key="purchases.no_purchases_yet">
            @forelse ($recent as $purchase)
                <tr>
                    <td><a href="{{ route('purchases.show', $purchase) }}">{{ $purchase->invoice_no }}</a></td>
                    <td>{{ $purchase->supplier?->name }}</td>
                    <td class="text-end">{{ $purchase->purchase_date?->format('d M Y') }}</td>
                    <td class="text-end">{{ $formatMoney($purchase->total_amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-3"><x-erp.bilingual-label key="purchases.no_purchases_yet" /></td></tr>
            @endforelse
        </x-erp.data-table>
    </x-erp.card>
</x-erp.layout>
