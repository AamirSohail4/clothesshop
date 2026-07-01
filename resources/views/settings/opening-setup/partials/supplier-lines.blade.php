@php
    $lines = $lines ?: [[]];
@endphp

<div class="erp-opening-lines" data-line-type="supplier">
    <div class="table-responsive">
        <table class="table erp-table align-middle mb-2">
            <thead>
                <tr>
                    <th><x-erp.bilingual-label key="opening_setup.supplier" /></th>
                    <th style="width: 12rem;"><x-erp.bilingual-label key="opening_setup.amount" /></th>
                    <th style="width: 5rem;"></th>
                </tr>
            </thead>
            <tbody id="supplier_lines_body">
                @foreach ($lines as $index => $line)
                    <tr class="erp-opening-line-row">
                        <td>
                            <select name="supplier_lines[{{ $index }}][supplier_id]" class="form-select form-select-sm">
                                <option value="">—</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}"
                                        @selected((int) ($line['supplier_id'] ?? 0) === $supplier->id)>
                                        {{ $supplier->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <input type="number"
                                   name="supplier_lines[{{ $index }}][amount]"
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
    @error('supplier_lines')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
    <button type="button" class="btn btn-sm btn-outline-primary" id="add_supplier_line">
        <i class="bi bi-plus-lg me-1"></i>
        <x-erp.bilingual-label key="opening_setup.add_supplier_line" />
    </button>
</div>

<template id="supplier_line_template">
    <tr class="erp-opening-line-row">
        <td>
            <select data-name="supplier_id" class="form-select form-select-sm">
                <option value="">—</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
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
