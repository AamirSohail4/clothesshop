<x-erp.layout :title="bilingual_en('purchases.new_purchase')">
    <x-erp.page-header title-key="purchases.new_purchase" subtitle-key="purchases.new_purchase_subtitle">
        <x-slot:actions>
            <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-list-ul me-1"></i>
                <x-erp.bilingual-label key="purchases.purchase_list" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>
    <x-erp.alerts />
    @include('purchases.partials.new-purchase-form')
</x-erp.layout>
