@php
    $hasLines = count($lines) > 0;
@endphp

<x-erp.card class="mb-3" :title-key="$titleKey">
    <div class="table-responsive p-3">
        @if (! $hasLines)
            <p class="text-muted mb-0"><x-erp.bilingual-label key="opening_setup.no_lines" /></p>
        @else
            <table class="table erp-table mb-0">
                <tbody>
                    @foreach ($lines as $line)
                        <tr>
                            @if (in_array('product', $columns, true))
                                <td>{{ ($products ?? [])[$line['product_id']] ?? '#' . $line['product_id'] }}</td>
                            @endif
                            @if (in_array('warehouse', $columns, true))
                                <td>{{ ($warehouses ?? [])[$line['warehouse_id']] ?? '#' . $line['warehouse_id'] }}</td>
                            @endif
                            @if (in_array('customer', $columns, true))
                                <td>{{ ($customers ?? [])[$line['customer_id']] ?? '#' . $line['customer_id'] }}</td>
                            @endif
                            @if (in_array('supplier', $columns, true))
                                <td>{{ ($suppliers ?? [])[$line['supplier_id']] ?? '#' . $line['supplier_id'] }}</td>
                            @endif
                            @if (in_array('description', $columns, true))
                                <td>{{ $line['description'] }}</td>
                            @endif
                            @if (in_array('direction', $columns, true))
                                <td>
                                    @if ($line['direction'] === 'payable')
                                        <x-erp.bilingual-label key="opening_setup.loan_payable" inline />
                                    @else
                                        <x-erp.bilingual-label key="opening_setup.loan_receivable" inline />
                                    @endif
                                </td>
                            @endif
                            @if (in_array('quantity', $columns, true))
                                <td class="text-end">{{ number_format((float) $line['quantity'], 3) }}</td>
                            @endif
                            @if (in_array('unit', $columns, true))
                                <td>{{ ($units ?? [])[$line['unit_id'] ?? 0] ?? '—' }}</td>
                            @endif
                            @if (in_array('amount', $columns, true))
                                <td class="text-end">Rs {{ number_format((float) $line['amount'], 0) }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</x-erp.card>
