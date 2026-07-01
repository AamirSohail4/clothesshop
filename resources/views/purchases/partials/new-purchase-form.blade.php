@php
    $defaultWarehouse = $warehouses->firstWhere('is_default', true)?->id ?? $warehouses->first()?->id;
    $initialLines = [['quantity' => 1, 'unit_price' => '']];
@endphp

<div class="new-purchase-form erp-form-page" id="new-purchase-form">
<form id="purchase-store-form" method="POST" action="{{ route('purchases.store') }}" autocomplete="off">
    @csrf
    <div class="erp-form-statusbar">
        <div class="erp-form-statusbar-left">
            <x-erp.badge color="primary">
                <x-erp.bilingual-label key="sales.draft" />
            </x-erp.badge>
            <span class="erp-form-statusbar-title">
                <x-erp.bilingual-label key="purchases.purchase_invoice" />
            </span>
        </div>
        <div class="erp-form-statusbar-actions d-none d-md-flex">
            <button type="submit" class="btn btn-sm btn-success">
                <i class="bi bi-check2-circle me-1"></i>
                <x-erp.bilingual-label key="purchases.save_purchase" />
            </button>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-9">
            <div class="row g-3 mb-1">
                <div class="col-lg-6">
                    <section class="erp-form-section erp-form-section--compact h-100">
                        <header class="erp-form-section-header">
                            <span class="erp-form-section-icon"><i class="bi bi-building"></i></span>
                            <h2 class="erp-form-section-title">
                                <x-erp.bilingual-label key="purchases.supplier" />
                            </h2>
                        </header>
                        <div class="erp-form-section-body">
                            <div class="row g-2">
                                <div class="col-12">
                                    <x-erp.form-label key="purchases.supplier" for="supplier_id" :required="true" />
                                    <select id="supplier_id" name="supplier_id" class="form-select form-select-sm @error('supplier_id') is-invalid @enderror" required autocomplete="off">
                                        <option value="">{{ bilingual_en('purchases.select_supplier') }}</option>
                                        @foreach ($suppliers as $supplier)
                                            <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>
                                                {{ $supplier->name }}{{ $supplier->company_name ? ' — '.$supplier->company_name : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('supplier_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <a href="{{ route('suppliers.create') }}" class="btn btn-outline-secondary btn-sm w-100">
                                        <i class="bi bi-plus-lg me-1"></i>
                                        <x-erp.bilingual-label key="purchases.add_supplier" />
                                    </a>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <div class="col-lg-6">
                    <section class="erp-form-section erp-form-section--compact h-100">
                        <header class="erp-form-section-header">
                            <span class="erp-form-section-icon"><i class="bi bi-receipt"></i></span>
                            <h2 class="erp-form-section-title">
                                <x-erp.bilingual-label key="purchases.purchase_details" />
                            </h2>
                        </header>
                        <div class="erp-form-section-body">
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <x-erp.form-label key="purchases.invoice_number" />
                                    <div id="next-invoice-number" class="erp-invoice-number erp-invoice-number--compact">{{ $nextInvoiceNumber ?? 'PUR-'.now()->format('y-m').'-000001' }}</div>
                                    <small class="text-muted"><x-erp.bilingual-label key="purchases.auto_on_save" /></small>
                                </div>
                                <div class="col-sm-6">
                                    <x-erp.form-label key="purchases.purchase_date" for="purchase_date" :required="true" />
                                    <input type="date" id="purchase_date" name="purchase_date" class="form-control form-control-sm"
                                           value="{{ old('purchase_date', now()->format('Y-m-d')) }}" required>
                                </div>
                                <div class="col-12">
                                    <x-erp.form-label key="sales.warehouse" for="warehouse_id" :required="true" />
                                    <select id="warehouse_id" name="warehouse_id" class="form-select form-select-sm" required>
                                        @foreach ($warehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}" @selected(old('warehouse_id', $defaultWarehouse) == $warehouse->id)>
                                                {{ $warehouse->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>

            <section class="erp-form-section erp-form-section--items erp-form-section--flush">
                <header class="erp-form-section-header">
                    <span class="erp-form-section-icon"><i class="bi bi-table"></i></span>
                    <h2 class="erp-form-section-title">
                        <x-erp.bilingual-label key="purchases.products" />
                    </h2>
                </header>
                <div class="table-responsive erp-invoice-items-wrap">
                    <table class="table erp-table erp-invoice-items mb-0" id="purchase-lines-table">
                        <thead>
                            <tr>
                                <th class="line-num-col text-center">#</th>
                                <th class="line-product-col"><x-erp.bilingual-label key="erp.product" /></th>
                                <th class="line-qty-col text-end"><x-erp.bilingual-label key="erp.quantity" /></th>
                                <th class="line-unit-col text-center"><x-erp.bilingual-label key="inventory.unit" /></th>
                                <th class="line-rate-col text-end"><x-erp.bilingual-label key="purchases.purchase_rate" /></th>
                                <th class="line-sale-rate-col text-end"><x-erp.bilingual-label key="purchases.sale_rate" /></th>
                                <th class="line-amount-col text-end"><x-erp.bilingual-label key="purchases.subtotal" /></th>
                                <th class="line-actions-col text-center"></th>
                            </tr>
                        </thead>
                        <tbody id="purchase-lines-body">
                            @foreach ($initialLines as $index => $line)
                                @include('purchases.partials.purchase-line-row', ['index' => $index, 'line' => $line])
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="erp-invoice-items-footer">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="add-purchase-line-btn">
                            <i class="bi bi-plus-lg me-1"></i>
                            <x-erp.bilingual-label key="purchases.add_row" />
                        </button>
                    </div>
                    <div class="erp-invoice-notes-compact">
                        <label class="form-label mb-1" for="notes">
                            <x-erp.bilingual-label key="purchases.notes_optional" />
                        </label>
                        <textarea id="notes" name="notes" class="form-control form-control-sm" rows="2"
                                  placeholder="">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-xl-3">
            <div class="erp-form-sidebar">
                <section class="erp-form-section">
                    <header class="erp-form-section-header">
                        <span class="erp-form-section-icon"><i class="bi bi-calculator"></i></span>
                        <h2 class="erp-form-section-title">
                            <x-erp.bilingual-label key="purchases.summary" />
                        </h2>
                    </header>
                    <div class="erp-form-section-body">
                        <div class="erp-summary-rows">
                            <div class="erp-summary-row erp-summary-row-total">
                                <span><x-erp.bilingual-label key="purchases.total_amount" /></span>
                                <span id="purchase-total">Rs 0</span>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="erp-form-section">
                    <header class="erp-form-section-header">
                        <span class="erp-form-section-icon"><i class="bi bi-credit-card"></i></span>
                        <h2 class="erp-form-section-title">
                            <x-erp.bilingual-label key="purchases.payment" />
                        </h2>
                    </header>
                    <div class="erp-form-section-body">
                        <div class="row g-2">
                            <div class="col-12">
                                <x-erp.form-label key="sales.payment_mode" for="payment_method" />
                                <select id="payment_method" name="payment_method" class="form-select form-select-sm">
                                    <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>{{ bilingual_en('enums.payment_mode.cash') }}@if(bilingual_show_urdu()) / {{ __('enums.payment_mode.cash', [], 'ur') }}@endif</option>
                                    <option value="bank" @selected(old('payment_method') === 'bank')>{{ bilingual_en('enums.payment_mode.bank') }}@if(bilingual_show_urdu()) / {{ __('enums.payment_mode.bank', [], 'ur') }}@endif</option>
                                </select>
                            </div>
                            <div class="col-12 {{ old('payment_method') === 'bank' ? '' : 'd-none' }}" id="payment-reference-wrap">
                                <x-erp.form-label key="purchases.receipt_no" for="payment_reference" />
                                <input type="text" id="payment_reference" name="payment_reference"
                                       class="form-control form-control-sm @error('payment_reference') is-invalid @enderror"
                                       value="{{ old('payment_reference') }}"
                                       autocomplete="off"
                                       @if(old('payment_method') === 'bank') required @endif>
                                @error('payment_reference')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <x-erp.form-label key="purchases.paid_amount" for="paid_amount" />
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">Rs</span>
                                    <input type="number" id="paid_amount" name="paid_amount" class="form-control"
                                           min="0" step="0.01" value="{{ old('paid_amount', 0) }}">
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="erp-payment-summary">
                                    <div class="erp-payment-summary-row">
                                        <span class="text-muted"><x-erp.bilingual-label key="purchases.total_amount" inline /></span>
                                        <span id="payment-total-display" class="fw-medium">Rs 0</span>
                                    </div>
                                    <div class="erp-payment-summary-row">
                                        <span class="text-muted"><x-erp.bilingual-label key="purchases.paid_amount" inline /></span>
                                        <span id="payment-paid-display" class="fw-medium">Rs 0</span>
                                    </div>
                                    <div class="erp-payment-due">
                                        <span class="text-muted"><x-erp.bilingual-label key="purchases.remaining_amount" inline /></span>
                                        <span class="erp-payment-due-amount" id="payment-remaining">Rs 0</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <footer class="erp-form-actions">
        <div class="erp-form-actions-inner">
            <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-x-lg me-1"></i>
                <x-erp.bilingual-label key="erp.cancel" />
            </a>
            <button type="submit" class="btn btn-success ms-auto">
                <i class="bi bi-check2-circle me-1"></i>
                <x-erp.bilingual-label key="purchases.save_purchase" />
            </button>
        </div>
    </footer>
</form>
</div>

<template id="purchase-line-template">
    @include('purchases.partials.purchase-line-row', [
        'index' => '__INDEX__',
        'line' => ['quantity' => 1, 'unit_price' => ''],
    ])
</template>

@push('styles')
    <link href="{{ asset('vendor/tom-select/css/tom-select.bootstrap5.min.css') }}?v={{ filemtime(public_path('vendor/tom-select/css/tom-select.bootstrap5.min.css')) }}" rel="stylesheet">
@endpush

@push('scripts')
    <script>
        window.PURCHASE_PRODUCT_CONFIG = {
            searchUrl: @json(route('purchases.products.index')),
            showUrl: @json(route('purchases.products.show', ['product' => '__ID__'])),
        };
        window.PURCHASE_INVOICE_CONFIG = {
            previewUrl: @json(route('purchases.next-invoice-number')),
        };
    </script>
    <script src="{{ asset('vendor/tom-select/js/tom-select.complete.min.js') }}?v={{ filemtime(public_path('vendor/tom-select/js/tom-select.complete.min.js')) }}"></script>
    <script src="{{ asset('js/sale-instant-search.js') }}"></script>
    <script src="{{ asset('js/new-purchase-lines.js') }}"></script>
    <script src="{{ asset('js/new-purchase-product.js') }}"></script>
    <script src="{{ asset('js/new-purchase-calculations.js') }}"></script>
    <script src="{{ asset('js/new-purchase-payment.js') }}"></script>
    <script src="{{ asset('js/new-purchase-form.js') }}"></script>
@endpush
