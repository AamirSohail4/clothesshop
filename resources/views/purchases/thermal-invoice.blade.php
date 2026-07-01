<x-print.thermal-page
    :title="'Purchase '.$purchase->invoice_no.' — '.$company['name']"
    :toolbar-title="'Thermal Purchase '.$purchase->invoice_no"
    :back-url="route('purchases.show', $purchase)"
    :a4-url="route('purchases.invoice', $purchase)"
>
    @include('purchases.partials.thermal-invoice-document')
</x-print.thermal-page>
