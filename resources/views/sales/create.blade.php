<x-erp.layout :title="bilingual_en('sales.new_sale')">
    <x-erp.page-header title-key="sales.new_sale" subtitle-key="sales.new_sale_subtitle">
        <x-slot:actions>
            <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-list-ul me-1"></i>
                <x-erp.bilingual-label key="sales.sales_list" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    @include('sales.partials.new-sale-form')
</x-erp.layout>
