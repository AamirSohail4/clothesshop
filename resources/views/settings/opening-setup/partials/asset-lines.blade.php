@php
    $lines = collect($lines ?? [])
        ->filter(fn ($line) => is_array($line) && (
            trim((string) ($line['description'] ?? '')) !== ''
            || (float) ($line['amount'] ?? 0) > 0
        ))
        ->values()
        ->all();
@endphp

<div class="erp-opening-lines" data-line-type="asset" data-allow-empty="1">
    @if ($lines === [])
        <p class="text-muted small mb-3" id="asset_lines_empty">
            <x-erp.bilingual-label key="opening_setup.no_assets_hint" inline />
        </p>
    @endif
    <div class="table-responsive {{ $lines === [] ? 'd-none' : '' }}" id="asset_lines_table_wrap">
        <table class="table erp-table align-middle mb-2">
            <thead>
                <tr>
                    <th><x-erp.bilingual-label key="opening_setup.description" /></th>
                    <th style="width: 12rem;"><x-erp.bilingual-label key="opening_setup.amount" /></th>
                    <th style="width: 5rem;"></th>
                </tr>
            </thead>
            <tbody id="asset_lines_body">
                @foreach ($lines as $index => $line)
                    <tr class="erp-opening-line-row">
                        <td>
                            <input type="text"
                                   name="fixed_asset_lines[{{ $index }}][description]"
                                   class="form-control form-control-sm"
                                   maxlength="200"
                                   value="{{ $line['description'] ?? '' }}">
                        </td>
                        <td>
                            <input type="number"
                                   name="fixed_asset_lines[{{ $index }}][amount]"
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
    @error('fixed_asset_lines')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
    <button type="button" class="btn btn-sm btn-outline-primary" id="add_asset_line">
        <i class="bi bi-plus-lg me-1"></i>
        <x-erp.bilingual-label key="opening_setup.add_asset_line" />
    </button>
</div>

<template id="asset_line_template">
    <tr class="erp-opening-line-row">
        <td>
            <input type="text" data-name="description" class="form-control form-control-sm" maxlength="200">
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
