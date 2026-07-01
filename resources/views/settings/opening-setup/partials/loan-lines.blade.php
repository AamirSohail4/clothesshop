@php
    $lines = collect($lines ?? [])
        ->filter(fn ($line) => is_array($line) && (
            trim((string) ($line['description'] ?? '')) !== ''
            || (float) ($line['amount'] ?? 0) > 0
        ))
        ->values()
        ->all();
@endphp

<div class="erp-opening-lines" data-line-type="loan" data-allow-empty="1">
    @if ($lines === [])
        <p class="text-muted small mb-3" id="loan_lines_empty">
            <x-erp.bilingual-label key="opening_setup.no_loans_hint" inline />
        </p>
    @endif
    <div class="table-responsive {{ $lines === [] ? 'd-none' : '' }}" id="loan_lines_table_wrap">
        <table class="table erp-table align-middle mb-2">
            <thead>
                <tr>
                    <th><x-erp.bilingual-label key="opening_setup.description" /></th>
                    <th style="width: 10rem;"><x-erp.bilingual-label key="opening_setup.loan_direction" /></th>
                    <th style="width: 10rem;"><x-erp.bilingual-label key="opening_setup.amount" /></th>
                    <th style="width: 5rem;"></th>
                </tr>
            </thead>
            <tbody id="loan_lines_body">
                @foreach ($lines as $index => $line)
                    <tr class="erp-opening-line-row">
                        <td>
                            <input type="text"
                                   name="loan_lines[{{ $index }}][description]"
                                   class="form-control form-control-sm"
                                   maxlength="200"
                                   value="{{ $line['description'] ?? '' }}">
                        </td>
                        <td>
                            <select name="loan_lines[{{ $index }}][direction]" class="form-select form-select-sm">
                                <option value="payable" @selected(($line['direction'] ?? 'payable') === 'payable')>
                                    <x-erp.bilingual-label key="opening_setup.loan_payable" />
                                </option>
                                <option value="receivable" @selected(($line['direction'] ?? '') === 'receivable')>
                                    <x-erp.bilingual-label key="opening_setup.loan_receivable" />
                                </option>
                            </select>
                        </td>
                        <td>
                            <input type="number"
                                   name="loan_lines[{{ $index }}][amount]"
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
    @error('loan_lines')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
    @error('loan_lines.*.description')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
    @error('loan_lines.*.amount')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
    <button type="button" class="btn btn-sm btn-outline-primary" id="add_loan_line">
        <i class="bi bi-plus-lg me-1"></i>
        <x-erp.bilingual-label key="opening_setup.add_loan_line" />
    </button>
</div>

<template id="loan_line_template">
    <tr class="erp-opening-line-row">
        <td>
            <input type="text" data-name="description" class="form-control form-control-sm" maxlength="200">
        </td>
        <td>
            <select data-name="direction" class="form-select form-select-sm">
                <option value="payable">We owe (payable)</option>
                <option value="receivable">Owed to us (receivable)</option>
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
