@php
    $lines = $lines ?: [[]];
@endphp

<div class="erp-opening-lines" data-line-type="customer">
    <div class="table-responsive">
        <table class="table erp-table align-middle mb-2">
            <thead>
                <tr>
                    <th><x-erp.bilingual-label key="opening_setup.customer" /></th>
                    <th style="width: 12rem;"><x-erp.bilingual-label key="opening_setup.amount" /></th>
                    <th style="width: 5rem;"></th>
                </tr>
            </thead>
            <tbody id="customer_lines_body">
                @foreach ($lines as $index => $line)
                    <tr class="erp-opening-line-row">
                        <td>
                            <select name="customer_lines[{{ $index }}][customer_id]" class="form-select form-select-sm">
                                <option value="">—</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}"
                                        @selected((int) ($line['customer_id'] ?? 0) === $customer->id)>
                                        {{ $customer->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <input type="number"
                                   name="customer_lines[{{ $index }}][amount]"
                                   class="form-control form-control-sm"
                                   step="0.01"
                                   min="0.01"
                                   value="{{ $line['amount'] ?? '' }}">
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger erp-remove-line">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @error('customer_lines')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
    <button type="button" class="btn btn-sm btn-outline-primary" id="add_customer_line">
        <i class="bi bi-plus-lg me-1"></i>
        <x-erp.bilingual-label key="opening_setup.add_customer_line" />
    </button>
</div>

<template id="customer_line_template">
    <tr class="erp-opening-line-row">
        <td>
            <select data-name="customer_id" class="form-select form-select-sm">
                <option value="">—</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <input type="number" data-name="amount" class="form-control form-control-sm" step="0.01" min="0.01">
        </td>
        <td class="text-end">
            <button type="button" class="btn btn-sm btn-outline-danger erp-remove-line">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    </tr>
</template>
