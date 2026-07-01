@php
    $isEdit = isset($sale);
    $formAction = $isEdit ? route('sales.update', $sale) : route('sales.store');
    $unitService = app(\App\Services\ProductUnitService::class);
    $defaultWarehouse = old('warehouse_id', $sale->warehouse_id ?? $warehouses->firstWhere('is_default', true)?->id ?? $warehouses->first()?->id);
    $oldLines = old('lines', $isEdit ? $sale->lines->map(fn ($l) => [
        'product_id' => $l->product_id,
        'quantity' => $l->quantity,
        'unit_price' => $l->unit_price,
    ])->toArray() : [['product_id' => '', 'quantity' => 1, 'unit_price' => '']]);
    if (empty($oldLines)) {
        $oldLines = [['product_id' => '', 'quantity' => 1, 'unit_price' => '']];
    }
    $saleFormProducts = $products->map(fn ($p) => [
        'id' => $p->id,
        'name' => $p->name,
        'price' => (float) $p->sale_price,
        'unit' => $unitService->saleUnitAbbreviation($p),
    ])->values();
@endphp

<form method="POST" action="{{ $formAction }}" id="sale-form">
    @csrf
    <input type="hidden" name="_form_token" value="{{ old('_form_token', (string) \Illuminate\Support\Str::uuid()) }}">
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <x-erp.card title-key="sales.sale_details">
                <div class="p-3">
                    <div class="row g-3">
                        @if ($isEdit)
                            <div class="col-md-4">
                                <x-erp.form-label key="sales.invoice_number" />
                                <input type="text" class="form-control" value="{{ $sale->sale_number }}" disabled readonly>
                            </div>
                        @else
                            <div class="col-md-4">
                                <x-erp.form-label key="sales.invoice_number" />
                                <input type="text" class="form-control" value="{{ $nextInvoiceNumber ?? bilingual_en('erp.auto_generated') }}" disabled readonly>
                                <small class="text-muted"><x-erp.bilingual-label key="erp.assigned_on_save" /></small>
                            </div>
                        @endif
                        <div class="col-md-4">
                            <x-erp.form-label key="sales.customer" />
                            <select name="customer_id" class="form-select">
                                <option value="">{{ bilingual_en('sales.walk_in_cash') }}</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}" @selected(old('customer_id', $sale->customer_id ?? '') == $customer->id)>
                                        {{ $customer->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <x-erp.form-label key="sales.warehouse" :required="true" />
                            <select name="warehouse_id" id="warehouse_id" class="form-select" required>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" @selected($defaultWarehouse == $warehouse->id)>
                                        {{ $warehouse->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <x-erp.form-label key="sales.sale_date" :required="true" />
                            <input type="date" name="sale_date" class="form-control" required
                                   value="{{ old('sale_date', isset($sale) ? $sale->sale_date->format('Y-m-d') : now()->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-4">
                            <x-erp.form-label key="sales.payment_mode" :required="true" />
                            <select name="payment_mode" id="payment_mode" class="form-select" required>
                                @foreach ($paymentModes as $mode)
                                    @php $modeLabels = $mode->bilingual(); @endphp
                                    <option value="{{ $mode->value }}" @selected(old('payment_mode', isset($sale) ? $sale->payment_mode->value : 'cash') === $mode->value)>
                                        {{ $modeLabels['en'] }}@if (bilingual_show_urdu() && $modeLabels['ur']) / {{ $modeLabels['ur'] }}@endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4" id="paid-amount-wrap">
                            <x-erp.form-label key="sales.paid_amount" />
                            <input type="number" name="paid_amount" id="paid_amount" class="form-control" min="0" step="0.01"
                                   value="{{ old('paid_amount', $sale->paid_amount ?? 0) }}">
                        </div>
                        <div class="col-12">
                            <x-erp.form-label key="sales.notes" />
                            <textarea name="notes" class="form-control" rows="2">{{ old('notes', $sale->notes ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
            </x-erp.card>
        </div>

        <div class="col-lg-4">
            <x-erp.card title-key="sales.summary">
                <div class="p-3">
                    <div class="mb-3">
                        <x-erp.form-label key="sales.discount" for="discount" />
                        <input type="number" name="discount" id="discount" class="form-control" min="0" step="0.01"
                               value="{{ old('discount', $sale->discount ?? 0) }}">
                    </div>
                    <div class="mb-3">
                        <x-erp.form-label key="sales.tax" for="tax" />
                        <input type="number" name="tax" id="tax" class="form-control" min="0" step="0.01"
                               value="{{ old('tax', $sale->tax ?? 0) }}">
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted"><x-erp.bilingual-label key="sales.subtotal" /></span>
                        <strong id="display-subtotal">Rs 0</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted"><x-erp.bilingual-label key="erp.total" /></span>
                        <strong class="fs-5 text-primary" id="display-total">Rs 0</strong>
                    </div>
                </div>
            </x-erp.card>
        </div>
    </div>

    <x-erp.card title-key="sales.line_items">
        <div class="p-3">
            <div class="table-responsive">
                <table class="table erp-table align-middle" id="lines-table">
                    <thead>
                        <tr>
                            <th style="min-width:220px"><x-erp.bilingual-label key="erp.product" /></th>
                            <th style="width:120px"><x-erp.bilingual-label key="sales.qty" /></th>
                            <th style="width:140px"><x-erp.bilingual-label key="sales.unit_price" /></th>
                            <th style="width:120px"><x-erp.bilingual-label key="sales.line_total" /></th>
                            <th style="width:50px"></th>
                        </tr>
                    </thead>
                    <tbody id="lines-body">
                        @foreach ($oldLines as $index => $line)
                            @include('sales.partials.line-row', ['index' => $index, 'line' => $line, 'products' => $products])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm mt-2" id="add-line-btn">
                <i class="bi bi-plus-lg me-1"></i>
                <x-erp.bilingual-label key="sales.add_product" />
            </button>
        </div>
    </x-erp.card>

    <div class="d-flex flex-wrap gap-2 mt-4">
        <button type="submit" name="action" value="save" class="btn btn-erp-primary">
            <i class="bi bi-save me-1"></i>
            <x-erp.bilingual-label key="sales.save_draft" />
        </button>
        <button type="submit" name="action" value="confirm" class="btn btn-success">
            <i class="bi bi-check-circle me-1"></i>
            <x-erp.bilingual-label key="sales.save_confirm" />
        </button>
        <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary">
            <x-erp.bilingual-label key="erp.cancel" />
        </a>
    </div>
</form>

<template id="line-row-template">
    @include('sales.partials.line-row', ['index' => '__INDEX__', 'line' => ['product_id' => '', 'quantity' => 1, 'unit_price' => ''], 'products' => $products])
</template>

@push('scripts')
    <script>
        window.SALE_FORM_CONFIG = {
            productInfoUrl: @json(route('sales.products.show', ['product' => '__ID__'])),
            products: @json($saleFormProducts)
        };
    </script>
    <script src="{{ asset('js/sale-field-errors.js') }}"></script>
    <script src="{{ asset('js/sale-form.js') }}"></script>
    @if ($errors->any())
        <script>window.SALE_FIELD_ERRORS = @json($errors->getMessages());</script>
    @endif
@endpush
