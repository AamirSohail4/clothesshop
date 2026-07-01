<x-print.thermal-page
    :title="'Receipt '.$payment->number.' — '.$company['name']"
    :toolbar-title="'Thermal Receipt '.$payment->number"
    :back-url="$payment->customer ? route('customers.show', $payment->customer) : route('customers.index')"
    :a4-url="route('customers.payments.receipt', $payment)"
    :auto-print="request()->boolean('auto')"
>
    @include('customers.payments.partials.thermal-receipt-document')
</x-print.thermal-page>
