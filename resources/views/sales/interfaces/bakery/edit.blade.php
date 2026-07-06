<x-erp.layout :title="bilingual_en('sales_interfaces.bakery_pos_edit').' '.$sale->number">
    <x-erp.page-header
        :title="bilingual_en('sales_interfaces.bakery_pos_edit').' '.$sale->number"
        :subtitle-key="$sale->status === \App\Enums\SaleStatus::Draft ? 'sales.edit_sale_draft_subtitle' : 'sales.edit_sale_admin_subtitle'"
    >
        <x-slot:actions>
            <a href="{{ route('sales.show', $sale) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-eye me-1"></i>
                <x-erp.bilingual-label key="erp.view" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    @include(sales_interface_view('form'), [
        'sale' => $sale,
        'selectedCustomer' => $sale->customer && $sale->customer->phone !== '0000000000' ? $sale->customer : null,
        'nextInvoiceNumber' => $sale->sale_number,
    ])
</x-erp.layout>
