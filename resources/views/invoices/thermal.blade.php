<x-print.thermal-page
    :title="'Invoice '.$sale->sale_number.' — '.$company['name']"
    :toolbar-title="'Thermal Invoice '.$sale->sale_number"
    :back-url="route('sales.show', $sale)"
    :a4-url="route('sales.invoice', $sale)"
>
    @include('invoices.partials.thermal-document')
</x-print.thermal-page>
