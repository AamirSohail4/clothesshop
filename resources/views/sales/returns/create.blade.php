@php
    $formatMoney = fn ($amount) => 'Rs ' . number_format((float) $amount, 2);
    $oldLines = collect(old('lines', []))->keyBy('sale_item_id');
    $jsMessages = [
        'no_items_left' => bilingual_en('sales.no_items_left_return'),
        'find_invoice' => bilingual_en('sales.find_invoice_to_load'),
        'enter_invoice' => bilingual_en('sales.enter_invoice_number'),
        'sale_not_found' => bilingual_en('sales.sale_not_found'),
        'search_error' => bilingual_en('sales.search_sales_error'),
    ];
@endphp

<x-erp.layout :title="bilingual_en('sales.new_sale_return')">
    <x-erp.page-header title-key="sales.new_sale_return" subtitle-key="sales.new_sale_return_subtitle">
        <x-slot:actions>
            <a href="{{ route('sales.returns.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="sales.back_to_list" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <form method="POST" action="{{ route('sales.returns.store') }}" id="sale-return-form">
        @csrf

        <x-erp.card title-key="sales.find_sale_invoice" class="mb-3">
            <div class="p-3">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-6">
                        <x-erp.form-label key="sales.sale_invoice_number" for="sale-search" />
                        <div class="input-group">
                            <input type="text" id="sale-search" class="form-control"
                                   placeholder="e.g. INV-26-06-000001"
                                   value="{{ $sale?->sale_number ?? old('sale_search') }}">
                            <button type="button" class="btn btn-erp-primary" id="sale-search-btn">
                                <i class="bi bi-search me-1"></i>
                                <x-erp.bilingual-label key="sales.find" />
                            </button>
                        </div>
                        <div class="form-text"><x-erp.bilingual-label key="sales.search_invoice_help" inline /></div>
                        <div id="sale-search-error" class="text-danger small mt-2 d-none"></div>
                    </div>
                    <div class="col-lg-3">
                        <x-erp.form-label key="sales.return_number" />
                        <input type="text" class="form-control" value="{{ $nextReturnNumber }}" readonly>
                    </div>
                    <div class="col-lg-3">
                        <x-erp.form-label key="sales.return_date" for="return_date" />
                        <input type="date" name="return_date" id="return_date" class="form-control @error('return_date') is-invalid @enderror"
                               value="{{ old('return_date', $defaultReturnDate) }}" required>
                        @error('return_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div id="sale-summary" class="mt-3 {{ $sale ? '' : 'd-none' }}">
                    <div class="alert alert-light border mb-0">
                        <div class="row g-2 small">
                            <div class="col-md-3"><strong><x-erp.bilingual-label key="sales.invoice" inline />:</strong> <span id="summary-invoice">{{ $sale?->sale_number }}</span></div>
                            <div class="col-md-3"><strong><x-erp.bilingual-label key="sales.customer" inline />:</strong> <span id="summary-customer">{{ $sale?->customer?->name ?? bilingual_en('sales.walk_in') }}</span></div>
                            <div class="col-md-3"><strong><x-erp.bilingual-label key="sales.sale_date" inline />:</strong> <span id="summary-date">{{ $sale?->sale_date?->format('d M Y') }}</span></div>
                            <div class="col-md-3"><strong><x-erp.bilingual-label key="sales.warehouse" inline />:</strong> <span id="summary-warehouse">{{ $sale?->warehouse?->name }}</span></div>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="sale_id" id="sale-id" value="{{ old('sale_id', $sale?->id) }}">
                @error('sale_id')
                    <div class="text-danger small mt-2">{{ $message }}</div>
                @enderror
            </div>
        </x-erp.card>

        <x-erp.card title-key="sales.items_to_return" class="mb-3">
            <div class="table-responsive">
                <table class="table erp-table align-middle mb-0" id="return-lines-table">
                    <thead>
                        <tr>
                            <th><x-erp.bilingual-label key="sales.product" /></th>
                            <th class="text-end"><x-erp.bilingual-label key="sales.sold" /></th>
                            <th class="text-end"><x-erp.bilingual-label key="sales.already_returned" /></th>
                            <th class="text-end"><x-erp.bilingual-label key="sales.returnable" /></th>
                            <th class="text-end"><x-erp.bilingual-label key="sales.unit_price" /></th>
                            <th style="width: 140px"><x-erp.bilingual-label key="sales.return_qty" /></th>
                            <th class="text-end"><x-erp.bilingual-label key="sales.line_total" /></th>
                        </tr>
                    </thead>
                    <tbody id="return-lines-body">
                        @if ($sale && $returnableLines->isNotEmpty())
                            @foreach ($returnableLines as $index => $line)
                                @php
                                    $oldQty = $oldLines->get($line['sale_item_id'])['quantity'] ?? '';
                                @endphp
                                <tr data-sale-item-id="{{ $line['sale_item_id'] }}"
                                    data-unit-price="{{ $line['unit_price'] }}"
                                    data-returnable="{{ $line['returnable_quantity'] }}">
                                    <td>
                                        <div class="fw-semibold">{{ $line['product_name'] }}</div>
                                        <div class="text-muted small">{{ $line['product_sku'] }}</div>
                                    </td>
                                    <td class="text-end">{{ number_format($line['sold_quantity'], 3) }} {{ $line['unit'] }}</td>
                                    <td class="text-end">{{ number_format($line['returned_quantity'], 3) }} {{ $line['unit'] }}</td>
                                    <td class="text-end fw-semibold">{{ number_format($line['returnable_quantity'], 3) }} {{ $line['unit'] }}</td>
                                    <td class="text-end">{{ $formatMoney($line['unit_price']) }}</td>
                                    <td>
                                        <input type="hidden" name="lines[{{ $index }}][sale_item_id]" value="{{ $line['sale_item_id'] }}">
                                        <div class="input-group input-group-sm">
                                            <input type="number"
                                                   name="lines[{{ $index }}][quantity]"
                                                   class="form-control text-end return-qty-input @error('lines.'.$index.'.quantity') is-invalid @enderror"
                                                   min="0"
                                                   max="{{ $line['returnable_quantity'] }}"
                                                   step="0.001"
                                                   value="{{ $oldQty }}"
                                                   placeholder="0">
                                            <span class="input-group-text">{{ $line['unit'] }}</span>
                                        </div>
                                    </td>
                                    <td class="text-end line-total">Rs 0.00</td>
                                </tr>
                            @endforeach
                        @else
                            <tr id="return-lines-empty">
                                <td colspan="7" class="text-center text-muted py-4">
                                    <x-erp.bilingual-label key="sales.find_invoice_to_load" />
                                </td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="6" class="text-end"><x-erp.bilingual-label key="sales.return_total" inline /></th>
                            <th class="text-end" id="return-grand-total">Rs 0.00</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @error('lines')
                <div class="text-danger small px-3 pb-3">{{ $message }}</div>
            @enderror
        </x-erp.card>

        <x-erp.card title-key="sales.refund_type" class="mb-3">
            <div class="p-3">
                <p class="text-muted small mb-3"><x-erp.bilingual-label key="sales.refund_type_help" inline /></p>
                <div class="row g-2">
                    @foreach ($refundTypes as $refundType)
                        @php
                            $helpKey = match ($refundType) {
                                \App\Enums\RefundType::Cash => 'sales.refund_type_cash_help',
                                \App\Enums\RefundType::Bank => 'sales.refund_type_bank_help',
                                default => 'sales.refund_type_balance_help',
                            };
                        @endphp
                        <div class="col-md-4">
                            <label class="erp-refund-type-option w-100 {{ old('refund_type', $defaultRefundType) === $refundType->value ? 'is-selected' : '' }}">
                                <input type="radio"
                                       name="refund_type"
                                       value="{{ $refundType->value }}"
                                       class="form-check-input me-2"
                                       @checked(old('refund_type', $defaultRefundType) === $refundType->value)
                                       required>
                                <span class="fw-semibold"><x-erp.bilingual-label :key="$refundType->labelKey()" inline /></span>
                                <span class="d-block text-muted small mt-1 ps-4"><x-erp.bilingual-label :key="$helpKey" inline /></span>
                            </label>
                        </div>
                    @endforeach
                </div>
                @error('refund_type')
                    <div class="text-danger small mt-2">{{ $message }}</div>
                @enderror
            </div>
        </x-erp.card>

        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <x-erp.card title-key="sales.reason">
                    <div class="p-3">
                        <textarea name="reason" rows="3" class="form-control @error('reason') is-invalid @enderror"
                                  placeholder="{{ bilingual_en('sales.optional_reason') }}">{{ old('reason') }}</textarea>
                        @error('reason')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </x-erp.card>
            </div>
            <div class="col-lg-6">
                <x-erp.card title-key="sales.notes">
                    <div class="p-3">
                        <textarea name="notes" rows="3" class="form-control @error('notes') is-invalid @enderror"
                                  placeholder="{{ bilingual_en('sales.internal_notes') }}">{{ old('notes') }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </x-erp.card>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('sales.returns.index') }}" class="btn btn-outline-secondary">
                <x-erp.bilingual-label key="erp.cancel" />
            </a>
            <button type="submit" class="btn btn-erp-primary" id="submit-return-btn" @disabled(! $sale || $returnableLines->isEmpty())>
                <i class="bi bi-check-lg me-1"></i>
                <x-erp.bilingual-label key="sales.save_return" />
            </button>
        </div>
    </form>

    @push('styles')
        <style>
            .erp-refund-type-option {
                display: block;
                border: 1px solid var(--erp-border);
                border-radius: 0.45rem;
                padding: 0.85rem 1rem;
                cursor: pointer;
                transition: border-color .15s, background .15s;
            }
            .erp-refund-type-option:hover { border-color: rgba(113, 75, 103, 0.45); }
            .erp-refund-type-option.is-selected {
                border-color: var(--erp-primary);
                background: rgba(113, 75, 103, 0.06);
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            (function () {
                const lookupUrl = @json(route('sales.returns.lookup'));
                const messages = @json($jsMessages);
                const searchInput = document.getElementById('sale-search');
                const searchBtn = document.getElementById('sale-search-btn');
                const searchError = document.getElementById('sale-search-error');
                const saleIdInput = document.getElementById('sale-id');
                const linesBody = document.getElementById('return-lines-body');
                const grandTotalEl = document.getElementById('return-grand-total');
                const submitBtn = document.getElementById('submit-return-btn');
                const summary = document.getElementById('sale-summary');

                function syncRefundTypeSelection() {
                    document.querySelectorAll('.erp-refund-type-option').forEach((option) => {
                        const input = option.querySelector('input[type="radio"]');
                        option.classList.toggle('is-selected', input?.checked);
                    });
                }

                document.querySelectorAll('input[name="refund_type"]').forEach((input) => {
                    input.addEventListener('change', syncRefundTypeSelection);
                });

                function setDefaultRefundType(value) {
                    const input = document.querySelector(`input[name="refund_type"][value="${value}"]`);
                    if (input) {
                        input.checked = true;
                        syncRefundTypeSelection();
                    }
                }

                function formatMoney(amount) {
                    return 'Rs ' + Number(amount).toLocaleString('en-IN', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                    });
                }

                function recalcTotals() {
                    let total = 0;

                    linesBody.querySelectorAll('tr[data-sale-item-id]').forEach((row) => {
                        const qty = parseFloat(row.querySelector('.return-qty-input')?.value || 0);
                        const price = parseFloat(row.dataset.unitPrice || 0);
                        const lineTotal = qty > 0 ? qty * price : 0;
                        total += lineTotal;
                        row.querySelector('.line-total').textContent = formatMoney(lineTotal);
                    });

                    grandTotalEl.textContent = formatMoney(total);
                }

                function bindQtyInputs() {
                    linesBody.querySelectorAll('.return-qty-input').forEach((input) => {
                        input.addEventListener('input', recalcTotals);
                    });
                    recalcTotals();
                }

                function renderLines(lines) {
                    if (!lines.length) {
                        linesBody.innerHTML = `
                            <tr id="return-lines-empty">
                                <td colspan="7" class="text-center text-muted py-4">
                                    ${messages.no_items_left}
                                </td>
                            </tr>`;
                        submitBtn.disabled = true;
                        return;
                    }

                    linesBody.innerHTML = lines.map((line, index) => `
                        <tr data-sale-item-id="${line.sale_item_id}"
                            data-unit-price="${line.unit_price}"
                            data-returnable="${line.returnable_quantity}">
                            <td>
                                <div class="fw-semibold">${line.product_name}</div>
                                <div class="text-muted small">${line.product_sku ?? ''}</div>
                            </td>
                            <td class="text-end">${Number(line.sold_quantity).toFixed(3)} ${line.unit}</td>
                            <td class="text-end">${Number(line.returned_quantity).toFixed(3)} ${line.unit}</td>
                            <td class="text-end fw-semibold">${Number(line.returnable_quantity).toFixed(3)} ${line.unit}</td>
                            <td class="text-end">${formatMoney(line.unit_price)}</td>
                            <td>
                                <input type="hidden" name="lines[${index}][sale_item_id]" value="${line.sale_item_id}">
                                <div class="input-group input-group-sm">
                                    <input type="number"
                                           name="lines[${index}][quantity]"
                                           class="form-control text-end return-qty-input"
                                           min="0"
                                           max="${line.returnable_quantity}"
                                           step="0.001"
                                           value=""
                                           placeholder="0">
                                    <span class="input-group-text">${line.unit}</span>
                                </div>
                            </td>
                            <td class="text-end line-total">Rs 0.00</td>
                        </tr>
                    `).join('');

                    submitBtn.disabled = false;
                    bindQtyInputs();
                }

                function updateSummary(sale) {
                    document.getElementById('summary-invoice').textContent = sale.sale_number;
                    document.getElementById('summary-customer').textContent = sale.customer_name;
                    document.getElementById('summary-date').textContent = sale.sale_date;
                    document.getElementById('summary-warehouse').textContent = sale.warehouse_name;
                    summary.classList.remove('d-none');
                }

                async function lookupSale() {
                    const term = searchInput.value.trim();
                    searchError.classList.add('d-none');
                    searchError.textContent = '';

                    if (!term) {
                        searchError.textContent = messages.enter_invoice;
                        searchError.classList.remove('d-none');
                        return;
                    }

                    searchBtn.disabled = true;

                    try {
                        const response = await fetch(`${lookupUrl}?q=${encodeURIComponent(term)}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        const data = await response.json();

                        if (!response.ok) {
                            searchError.textContent = data.message || messages.sale_not_found;
                            searchError.classList.remove('d-none');
                            saleIdInput.value = '';
                            linesBody.innerHTML = `
                                <tr id="return-lines-empty">
                                    <td colspan="7" class="text-center text-muted py-4">
                                        ${messages.find_invoice}
                                    </td>
                                </tr>`;
                            submitBtn.disabled = true;
                            summary.classList.add('d-none');
                            return;
                        }

                        saleIdInput.value = data.sale.id;
                        updateSummary(data.sale);
                        if (data.sale.default_refund_type) {
                            setDefaultRefundType(data.sale.default_refund_type);
                        }
                        renderLines(data.lines);
                    } catch (error) {
                        searchError.textContent = messages.search_error;
                        searchError.classList.remove('d-none');
                    } finally {
                        searchBtn.disabled = false;
                    }
                }

                searchBtn.addEventListener('click', lookupSale);
                searchInput.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        lookupSale();
                    }
                });

                bindQtyInputs();
            })();
        </script>
    @endpush
</x-erp.layout>
