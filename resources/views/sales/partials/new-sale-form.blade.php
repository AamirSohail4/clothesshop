@php
    use App\Enums\SaleStatus;
    use App\Services\Sales\WalkInCustomerService;

    $isEdit = isset($sale);
    $isDraftEdit = $isEdit && $sale->status === SaleStatus::Draft;
    $walkInCustomerId = app(WalkInCustomerService::class)->id();
    $defaultWarehouse = old('warehouse_id', isset($sale) ? $sale->warehouse_id : ($warehouses->firstWhere('is_default', true)?->id ?? $warehouses->first()?->id));
    $defaultCustomerId = old(
        'customer_id',
        $isEdit
            ? ($sale->customer_id == $walkInCustomerId ? 'walk-in' : $sale->customer_id)
            : 'walk-in',
    );

    $initialLines = old('lines', $isEdit
        ? $sale->lines->map(fn ($item) => [
            'product_id' => $item->product_id,
            'quantity' => $item->quantity,
            'unit_id' => $item->unit_id,
            'unit_price' => $item->unit_price,
            'discount_amount' => $item->discount_amount,
            'description' => $item->description ?? '',
        ])->values()->toArray()
        : null);

    if (! is_array($initialLines) || $initialLines === []) {
        $initialLines = [['quantity' => 1, 'discount' => 0, 'discount_amount' => 0]];
    }

    $editStockAddBack = [];

    if ($isEdit) {
        $unitService = app(\App\Services\ProductUnitService::class);

        foreach ($sale->lines as $item) {
            if (! $item->product) {
                continue;
            }

            $productId = (int) $item->product_id;
            $editStockAddBack[$productId] = ($editStockAddBack[$productId] ?? 0)
                + $unitService->toStockQuantityFromUnit($item->product, (float) $item->quantity, (int) $item->unit_id);
        }
    }
@endphp

<div class="new-sale-form erp-form-page" id="new-sale-form">
<form id="sale-store-form" method="POST" action="{{ $isEdit ? route('sales.update', $sale) : route('sales.store') }}" autocomplete="off">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif
    <input type="hidden" name="_form_token" value="{{ old('_form_token', (string) \Illuminate\Support\Str::uuid()) }}">
    <div id="sale-dynamic-lines"></div>
    <div class="erp-form-statusbar">
        <div class="erp-form-statusbar-left">
            <x-erp.badge :color="$isDraftEdit ? 'secondary' : 'primary'">
                @if ($isEdit && ! $isDraftEdit)
                    <x-erp.bilingual-label key="sales.confirmed" />
                @else
                    <x-erp.bilingual-label key="sales.draft" />
                @endif
            </x-erp.badge>
            <span class="erp-form-statusbar-title">
                @if ($isEdit)
                    {{ $sale->sale_number }}
                @else
                    <x-erp.bilingual-label key="sales.new_sale_invoice" />
                @endif
            </span>
        </div>
        <div class="erp-form-statusbar-actions d-none d-md-flex">
            @if ($isDraftEdit)
                <button type="submit" name="action" value="save" class="btn btn-sm btn-erp-primary me-1">
                    <i class="bi bi-save me-1"></i>
                    <x-erp.bilingual-label key="sales.save_draft" />
                </button>
                <button type="submit" name="action" value="confirm" class="btn btn-sm btn-success" id="save-sale-btn">
                    <i class="bi bi-check2-circle me-1"></i>
                    <x-erp.bilingual-label key="sales.save_confirm" />
                </button>
            @else
                <button type="submit" class="btn btn-sm btn-success" id="save-sale-btn">
                    <i class="bi bi-check2-circle me-1"></i>
                    <x-erp.bilingual-label key="{{ $isEdit ? 'sales.save_changes' : 'sales.save_sale' }}" />
                </button>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-9">
            <div class="row g-3 mb-1">
                {{-- Customer --}}
                <div class="col-lg-6">
                    <section class="erp-form-section erp-form-section--compact erp-customer-panel h-100">
                        <header class="erp-form-section-header">
                            <span class="erp-form-section-icon"><i class="bi bi-person-badge"></i></span>
                            <h2 class="erp-form-section-title">
                                <x-erp.bilingual-label key="sales.customer" />
                            </h2>
                        </header>
                        <div class="erp-form-section-body">
                            <div class="erp-customer-search-block">
                                <label class="form-label" for="customer_search_query">
                                    <x-erp.bilingual-label key="erp.search" inline />
                                </label>
                                <div class="input-group erp-customer-search-group">
                                    <input type="text"
                                           id="customer_search_query"
                                           class="form-control"
                                           placeholder="{{ bilingual_en('sales.customer_search_placeholder') }}"
                                           autocomplete="off">
                                    <button type="button" class="btn btn-erp-primary erp-search-btn" id="customer-search-btn" title="{{ bilingual_en('erp.search') }}">
                                        <i class="bi bi-search"></i>
                                        <span class="d-none d-sm-inline">
                                            <x-erp.bilingual-label key="erp.search" inline />
                                        </span>
                                    </button>
                                </div>
                                <div class="small text-danger d-none mt-1" id="customer-search-feedback"></div>
                                <div class="list-group d-none mt-2 erp-customer-search-results" id="customer-search-results"></div>
                            </div>

                            <div class="erp-customer-select-block">
                                <label class="form-label" for="customer_id">
                                    <x-erp.bilingual-label key="sales.selected_customer" inline />
                                </label>
                                <select id="customer_id" name="customer_id" class="form-select form-select-sm @error('customer_id') is-invalid @enderror" autocomplete="off">
                                    <option value="walk-in" @selected((string) $defaultCustomerId === 'walk-in')>{{ bilingual_en('sales.walk_in') }}@if (bilingual_show_urdu()) / {{ __('sales.walk_in', [], 'ur') }}@endif</option>
                                    @if ($selectedCustomer ?? null)
                                        <option value="{{ $selectedCustomer->id }}"
                                                @selected((string) $defaultCustomerId === (string) $selectedCustomer->id)
                                                data-phone="{{ $selectedCustomer->phone }}"
                                                data-address="{{ $selectedCustomer->address }}"
                                                data-balance="{{ (float) $selectedCustomer->balance }}"
                                                data-credit-limit="{{ (float) $selectedCustomer->credit_limit }}">
                                            {{ $selectedCustomer->name }}
                                        </option>
                                    @endif
                                </select>
                                @error('customer_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>

                            <div class="erp-customer-add-row">
                                <button type="button"
                                        class="btn btn-outline-secondary btn-sm erp-customer-add-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#addCustomerModal">
                                    <i class="bi bi-person-plus"></i>
                                    <x-erp.bilingual-label key="sales.add_customer" inline />
                                </button>
                            </div>

                            <div class="erp-customer-meta">
                                <div class="erp-customer-meta-item">
                                    <label class="form-label" for="customer_phone">
                                        <x-erp.bilingual-label key="erp.phone" inline />
                                    </label>
                                    <input type="text" id="customer_phone" class="form-control form-control-sm erp-customer-meta-input" placeholder="—" readonly>
                                </div>
                                <div class="erp-customer-meta-item">
                                    <label class="form-label" for="customer_credit_limit">
                                        <x-erp.bilingual-label key="customers.credit_limit" inline />
                                    </label>
                                    <input type="text" id="customer_credit_limit" class="form-control form-control-sm erp-customer-meta-input" placeholder="—" readonly>
                                </div>
                                <div class="erp-customer-meta-item erp-customer-meta-item--full">
                                    <label class="form-label" for="customer_address">
                                        <x-erp.bilingual-label key="erp.address" inline />
                                    </label>
                                    <input type="text" id="customer_address" class="form-control form-control-sm erp-customer-meta-input" placeholder="—" readonly>
                                </div>
                            </div>

                            <div class="erp-customer-extras d-none" id="customer-credit-panel">
                                <div class="erp-customer-balance erp-customer-balance--compact" id="customer-balance-wrap">
                                    <span class="text-muted small" id="customer-balance-label">
                                        <x-erp.bilingual-label key="sales.account_balance" inline />
                                    </span>
                                    <div class="fw-semibold" id="customer_balance">Rs 0</div>
                                </div>
                            </div>

                            <div class="erp-customer-extras d-none" id="customer-history-panel">
                                <div class="erp-customer-history">
                                    <div class="erp-customer-history-item">
                                        <span class="text-muted"><x-erp.bilingual-label key="sales.last_payment" inline />:</span>
                                        <span id="customer_last_payment">—</span>
                                    </div>
                                    <div class="erp-customer-history-item">
                                        <span class="text-muted"><x-erp.bilingual-label key="sales.last_purchase" inline />:</span>
                                        <span id="customer_last_purchase">—</span>
                                    </div>
                                </div>
                            </div>

                            <div class="d-none" id="customer-unpaid-warning">
                                <div class="alert alert-warning py-2 mb-0 small mt-2">
                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                    <span id="customer-unpaid-warning-text">
                                        <x-erp.bilingual-label key="sales.unpaid_warning" />
                                    </span>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                {{-- Invoice Information --}}
                <div class="col-lg-6">
                    <section class="erp-form-section erp-form-section--compact h-100">
                        <header class="erp-form-section-header">
                            <span class="erp-form-section-icon"><i class="bi bi-receipt"></i></span>
                            <h2 class="erp-form-section-title">
                                <x-erp.bilingual-label key="sales.invoice_information" />
                            </h2>
                        </header>
                        <div class="erp-form-section-body">
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <x-erp.form-label key="sales.invoice_number" />
                                    <div id="next-invoice-number" class="erp-invoice-number erp-invoice-number--compact">{{ $nextInvoiceNumber ?? 'SAL-'.now()->format('y-m').'-000001' }}</div>
                                    @if (! $isEdit)
                                        <small class="text-muted"><x-erp.bilingual-label key="sales.auto_on_save" /></small>
                                    @endif
                                </div>
                                <div class="col-sm-6">
                                    <x-erp.form-label key="sales.invoice_date" for="sale_date" :required="true" />
                                    <input type="date" id="sale_date" name="sale_date" class="form-control form-control-sm" value="{{ old('sale_date', isset($sale) ? $sale->sale_date->format('Y-m-d') : now()->format('Y-m-d')) }}" required>
                                </div>
                                <div class="col-sm-6">
                                    <x-erp.form-label key="sales.warehouse" for="warehouse_id" :required="true" />
                                    <select id="warehouse_id" name="warehouse_id" class="form-select form-select-sm @error('warehouse_id') is-invalid @enderror" required>
                                        @foreach ($warehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}" @selected($defaultWarehouse == $warehouse->id)>
                                                {{ $warehouse->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <x-erp.form-label key="sales.due_date" for="due_date" />
                                    <input type="date" id="due_date" name="due_date" class="form-control form-control-sm" value="{{ old('due_date', isset($sale) && $sale->due_date ? $sale->due_date->format('Y-m-d') : '') }}">
                                </div>
                                <div class="col-12">
                                    <x-erp.form-label key="sales.customer_reference" for="reference" />
                                    <input type="text" id="reference" name="customer_reference" class="form-control form-control-sm" value="{{ old('customer_reference', isset($sale) ? $sale->customer_reference : '') }}" placeholder="{{ bilingual_en('sales.customer_reference_placeholder') }}">
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>

            {{-- Invoice Items --}}
            <section class="erp-form-section erp-form-section--items erp-form-section--flush">
                <header class="erp-form-section-header">
                    <span class="erp-form-section-icon"><i class="bi bi-table"></i></span>
                    <h2 class="erp-form-section-title">
                        <x-erp.bilingual-label key="sales.invoice_items" />
                    </h2>
                </header>
                <div class="table-responsive erp-invoice-items-wrap">
                    <table class="table erp-table erp-invoice-items mb-0" id="lines-table">
                        <thead>
                            <tr>
                                <th class="line-num-col">#</th>
                                <th class="line-product-col"><x-erp.bilingual-label key="erp.product" /></th>
                                <th class="line-desc-col"><x-erp.bilingual-label key="sales.description" /></th>
                                <th class="line-qty-col"><x-erp.bilingual-label key="sales.qty" /></th>
                                <th class="line-unit-col"><x-erp.bilingual-label key="sales.unit" /></th>
                                <th class="line-rate-col"><x-erp.bilingual-label key="print.rate" /></th>
                                <th class="line-discount-col"><x-erp.bilingual-label key="sales.disc" /></th>
                                <th class="line-amount-col text-end"><x-erp.bilingual-label key="print.amount" /></th>
                                <th class="line-actions-col"></th>
                            </tr>
                        </thead>
                        <tbody id="lines-body">
                            @foreach ($initialLines as $index => $line)
                                @include('sales.partials.new-sale-line-row', [
                                    'index' => $index,
                                    'line' => $line,
                                ])
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="erp-invoice-items-footer">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="add-line-btn">
                            <i class="bi bi-plus-lg me-1"></i>
                            <x-erp.bilingual-label key="sales.add_row" />
                        </button>
                        <span class="erp-keyboard-hints text-muted small d-none d-md-inline">
                            <kbd>Tab</kbd> next · <kbd>Ctrl</kbd>+<kbd>Enter</kbd> add row
                        </span>
                    </div>
                    <div class="erp-invoice-notes-compact">
                        <label class="form-label mb-1" for="notes">
                            <x-erp.bilingual-label key="sales.notes_optional" />
                        </label>
                        <textarea id="notes" name="notes" class="form-control form-control-sm" rows="2"
                                  placeholder="{{ bilingual_en('sales.notes_placeholder') }}">{{ old('notes', isset($sale) ? ($sale->saleNotes->first()?->content ?? '') : '') }}</textarea>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-xl-3">
            <div class="erp-form-sidebar">
                {{-- Summary --}}
                <section class="erp-form-section">
                    <header class="erp-form-section-header">
                        <span class="erp-form-section-icon"><i class="bi bi-calculator"></i></span>
                        <h2 class="erp-form-section-title">
                            <x-erp.bilingual-label key="sales.summary" />
                        </h2>
                    </header>
                    <div class="erp-form-section-body">
                        <div class="erp-summary-rows">
                            <div class="erp-summary-row">
                                <span class="text-muted"><x-erp.bilingual-label key="sales.subtotal" /></span>
                                <span id="summary-subtotal" class="fw-medium">Rs 0</span>
                            </div>
                            <div class="erp-summary-row align-items-center">
                                <label class="text-muted mb-0" for="discount"><x-erp.bilingual-label key="sales.discount" /></label>
                                <input type="number" id="discount" name="discount" class="form-control form-control-sm erp-summary-input @error('discount') is-invalid @enderror"
                                       min="0" step="0.01" value="{{ old('discount', isset($sale) ? $sale->discount_amount : 0) }}">
                            </div>
                            <div class="erp-summary-row align-items-center">
                                <label class="text-muted mb-0" for="loading_charges"><x-erp.bilingual-label key="sales.loading_charges" /></label>
                                <input type="number" id="loading_charges" name="loading_charges" class="form-control form-control-sm erp-summary-input @error('loading_charges') is-invalid @enderror"
                                       min="0" step="0.01" value="{{ old('loading_charges', isset($sale) ? $sale->loading_charges : 0) }}">
                            </div>
                            <div class="erp-summary-row align-items-center">
                                <label class="text-muted mb-0" for="transport_charges"><x-erp.bilingual-label key="sales.transport_charges" /></label>
                                <input type="number" id="transport_charges" name="transport_charges" class="form-control form-control-sm erp-summary-input @error('transport_charges') is-invalid @enderror"
                                       min="0" step="0.01" value="{{ old('transport_charges', isset($sale) ? $sale->transport_charges : 0) }}">
                            </div>
                            <div class="erp-summary-row align-items-center">
                                <label class="text-muted mb-0" for="tax"><x-erp.bilingual-label key="sales.tax" /></label>
                                <input type="number" id="tax" name="tax" class="form-control form-control-sm erp-summary-input"
                                       min="0" step="0.01" value="{{ old('tax', isset($sale) ? $sale->tax_amount : 0) }}">
                            </div>
                            <div class="erp-summary-row erp-summary-row-total @error('grand_total') is-invalid-wrap @enderror">
                                <span><x-erp.bilingual-label key="sales.grand_total" /></span>
                                <span id="summary-grand-total">Rs 0</span>
                            </div>
                            @error('grand_total')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </section>

                {{-- Payment Information --}}
                <section class="erp-form-section">
                    <header class="erp-form-section-header">
                        <span class="erp-form-section-icon"><i class="bi bi-credit-card"></i></span>
                        <h2 class="erp-form-section-title">
                            <x-erp.bilingual-label key="sales.payment_information" />
                        </h2>
                    </header>
                    <div class="erp-form-section-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <x-erp.form-label key="sales.payment_mode" for="payment_mode" />
                                <select id="payment_mode" name="payment_mode" class="form-select">
                                    @foreach ($paymentModes as $mode)
                                        @php $modeLabels = $mode->bilingual(); @endphp
                                        <option value="{{ $mode->value }}" @selected(old('payment_mode', isset($sale) ? $sale->payment_mode->value : 'cash') === $mode->value)>
                                            {{ $modeLabels['en'] }}@if (bilingual_show_urdu() && $modeLabels['ur']) / {{ $modeLabels['ur'] }}@endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <div class="erp-payment-type-wrap">
                                    <span class="text-muted small">
                                        <x-erp.bilingual-label key="sales.payment_type" />
                                    </span>
                                    <div>
                                        <span class="erp-badge bg-secondary text-white" id="payment-type-badge">Full Payment</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12" id="paid-amount-wrap">
                                <x-erp.form-label key="sales.amount_paid" for="paid_amount" />
                                <div class="input-group">
                                    <span class="input-group-text">Rs</span>
                                    <input type="number" id="paid_amount" name="paid_amount" class="form-control" min="0" step="0.01" value="{{ old('paid_amount', isset($sale) ? $sale->paid_amount : 0) }}">
                                </div>
                                <small class="text-muted" id="paid-amount-hint"></small>
                            </div>
                            <div class="col-12 d-none" id="payment-reference-wrap">
                                <label class="form-label" for="payment_reference" id="payment-reference-label">Payment Reference</label>
                                <input type="text" id="payment_reference" name="payment_reference" class="form-control" value="{{ old('payment_reference', isset($sale) ? ($sale->salePayments->first()?->reference ?? '') : '') }}" placeholder="" autocomplete="off">
                            </div>
                            <div class="col-12">
                                <div class="erp-payment-summary">
                                    <div class="erp-payment-summary-row">
                                        <span class="text-muted">
                                            <x-erp.bilingual-label key="sales.grand_total" />
                                        </span>
                                        <span id="payment-grand-total" class="fw-medium">Rs 0</span>
                                    </div>
                                    <div class="erp-payment-summary-row">
                                        <span class="text-muted">
                                            <x-erp.bilingual-label key="sales.amount_paid" />
                                        </span>
                                        <span id="payment-paid-display" class="fw-medium">Rs 0</span>
                                    </div>
                                    <div class="erp-payment-summary-row d-none" id="advance-from-account-wrap">
                                        <span class="text-muted">
                                            <x-erp.bilingual-label key="sales.advance_from_account" />
                                        </span>
                                        <span id="advance-from-account" class="fw-medium text-info">Rs 0</span>
                                    </div>
                                    <div class="erp-payment-due" id="remaining-balance-wrap">
                                        <span class="text-muted" id="remaining-balance-label">
                                            <x-erp.bilingual-label key="sales.remaining_balance" />
                                        </span>
                                        <span class="erp-payment-due-amount" id="balance-due">Rs 0</span>
                                    </div>
                                    <div class="erp-payment-advance d-none" id="advance-balance-wrap">
                                        <span class="text-muted">
                                            <x-erp.bilingual-label key="sales.advance_balance" />
                                        </span>
                                        <span class="erp-payment-advance-amount" id="advance-balance">Rs 0</span>
                                    </div>
                                    <div class="erp-payment-due d-none" id="customer-total-outstanding-wrap">
                                        <span class="text-muted"><x-erp.bilingual-label key="sales.remaining_after_sale" /></span>
                                        <span class="erp-payment-due-amount" id="customer-total-outstanding">Rs 0</span>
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
            <a href="{{ $isEdit ? route('sales.show', $sale) : route('sales.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-x-lg me-1"></i>
                <x-erp.bilingual-label key="erp.discard" />
            </a>
            <div class="d-flex flex-wrap gap-2 ms-auto">
                @if ($isDraftEdit)
                    <button type="submit" name="action" value="save" class="btn btn-erp-primary">
                        <i class="bi bi-save me-1"></i>
                        <x-erp.bilingual-label key="sales.save_draft" />
                    </button>
                    <button type="submit" name="action" value="confirm" class="btn btn-success" id="save-sale-btn-footer">
                        <i class="bi bi-check2-circle me-1"></i>
                        <x-erp.bilingual-label key="sales.save_confirm" />
                    </button>
                @else
                    <button type="submit" class="btn btn-success" id="save-sale-btn-footer">
                        <i class="bi bi-check2-circle me-1"></i>
                        <x-erp.bilingual-label key="{{ $isEdit ? 'sales.save_changes' : 'sales.save_sale' }}" />
                    </button>
                @endif
            </div>
        </div>
    </footer>
</form>
</div>

<div class="modal fade" id="addCustomerModal" tabindex="-1" aria-labelledby="addCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addCustomerModalLabel">
                    <i class="bi bi-person-plus me-2"></i>
                    <x-erp.bilingual-label key="sales.add_customer" />
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="add-customer-form">
                <div class="modal-body">
                    <div id="add-customer-alert" class="alert alert-danger d-none" role="alert"></div>
                    <div class="mb-3">
                        <x-erp.form-label key="erp.name" for="new_customer_name" :required="true" />
                        <input type="text" id="new_customer_name" name="name" class="form-control" required autofocus>
                    </div>
                    <div class="mb-3">
                        <x-erp.form-label key="erp.phone" for="new_customer_phone" />
                        <input type="text" id="new_customer_phone" name="phone" class="form-control" placeholder="03xx-xxxxxxx">
                    </div>
                    <div class="mb-3">
                        <x-erp.form-label key="erp.address" for="new_customer_address" />
                        <textarea id="new_customer_address" name="address" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-0">
                        <x-erp.form-label key="customers.credit_limit" for="new_customer_credit_limit" />
                        <div class="input-group">
                            <span class="input-group-text">Rs</span>
                            <input type="number" id="new_customer_credit_limit" name="credit_limit"
                                   class="form-control" min="0" step="0.01" value="0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-erp-primary" id="add-customer-submit">
                        <span class="submit-label"><i class="bi bi-check2 me-1"></i> Save Customer</span>
                        <span class="submit-loading d-none">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                            Saving…
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<template id="new-sale-line-template">
    @include('sales.partials.new-sale-line-row', [
        'index' => '__INDEX__',
        'line' => ['quantity' => 1, 'discount' => 0],
    ])
</template>

@push('styles')
    <link href="{{ asset('vendor/tom-select/css/tom-select.bootstrap5.min.css') }}?v={{ filemtime(public_path('vendor/tom-select/css/tom-select.bootstrap5.min.css')) }}" rel="stylesheet">
@endpush

@push('scripts')
    @php
        $assetVersion = fn (string $path) => filemtime(public_path($path));
        $paymentModeConfig = collect($paymentModes)->map(fn ($mode) => [
            'value' => $mode->value,
            'label' => $mode->label(),
            'requiresReference' => $mode->requiresReference(),
            'referenceLabel' => $mode->referenceLabel(),
        ])->values();
    @endphp
    <script>
        window.SALE_CUSTOMER_CONFIG = {
            searchUrl: @json(route('sales.customers.index')),
            showUrl: @json(route('sales.customers.show', ['customer' => '__ID__'])),
            storeUrl: @json(route('sales.customers.store')),
            csrfToken: @json(csrf_token()),
            walkInValue: 'walk-in',
            walkInLabel: 'Walk-In Customer',
        };
        window.SALE_INVOICE_CONFIG = {
            previewUrl: @json(route('sales.next-invoice-number')),
        };
        window.SALE_PRODUCT_CONFIG = {
            searchUrl: @json(route('sales.products.index')),
            showUrl: @json(route('sales.products.show', ['product' => '__ID__'])),
        };
        window.SALE_FORM_MODE = @json($isEdit ? 'edit' : 'create');
        window.SALE_IS_DRAFT = @json($isDraftEdit ?? false);
        window.SALE_INITIAL_LINES = @json($initialLines);
        window.SALE_EDIT_STOCK_ADDBACK = @json($editStockAddBack ?? []);
        window.SALE_PAYMENT_CONFIG = {
            modes: @json($paymentModeConfig),
            typeLabels: {
                full: 'Full Payment',
                partial: 'Partial Payment',
                advance: 'Advance Payment',
                credit: 'Credit Sale',
            },
            typeColors: {
                full: 'success',
                partial: 'warning',
                advance: 'info',
                credit: 'danger',
            },
        };
    </script>
    <script src="{{ asset('vendor/tom-select/js/tom-select.complete.min.js') }}?v={{ filemtime(public_path('vendor/tom-select/js/tom-select.complete.min.js')) }}"></script>
    <script src="{{ asset('js/sale-instant-search.js') }}?v={{ $assetVersion('js/sale-instant-search.js') }}"></script>
    <script src="{{ asset('js/sale-field-errors.js') }}?v={{ $assetVersion('js/sale-field-errors.js') }}"></script>
    <script src="{{ asset('js/new-sale-customer.js') }}?v={{ $assetVersion('js/new-sale-customer.js') }}"></script>
    <script src="{{ asset('js/new-sale-lines.js') }}?v={{ $assetVersion('js/new-sale-lines.js') }}"></script>
    <script src="{{ asset('js/new-sale-product.js') }}?v={{ $assetVersion('js/new-sale-product.js') }}"></script>
    <script src="{{ asset('js/new-sale-calculations.js') }}?v={{ $assetVersion('js/new-sale-calculations.js') }}"></script>
    <script src="{{ asset('js/new-sale-payment.js') }}?v={{ $assetVersion('js/new-sale-payment.js') }}"></script>
    <script src="{{ asset('js/new-sale-save.js') }}?v={{ $assetVersion('js/new-sale-save.js') }}"></script>
    <script src="{{ asset('js/new-sale-form.js') }}?v={{ $assetVersion('js/new-sale-form.js') }}"></script>
    @if ($errors->any())
        <script>window.SALE_FIELD_ERRORS = @json($errors->getMessages());</script>
    @endif
@endpush
