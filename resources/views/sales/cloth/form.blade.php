@php
    use App\Services\ProductUnitService;
    use App\Services\Sales\WalkInCustomerService;
    use App\Services\StockService;
    use App\Models\ProductCategory;

    $isEdit = isset($sale);
    $unitService = app(ProductUnitService::class);
    $stockService = app(StockService::class);
    $walkInCustomerId = app(WalkInCustomerService::class)->id();
    $defaultWarehouse = old('warehouse_id', $warehouses->firstWhere('is_default', true)?->id ?? $warehouses->first()?->id);
    $defaultCustomerId = old('customer_id', $isEdit
        ? ($sale->customer_id == $walkInCustomerId ? 'walk-in' : $sale->customer_id)
        : 'walk-in');

    $products->load(['category:id,name,parent_id', 'category.parent:id,name']);

    $clothCatalog = $products->map(function ($product) use ($unitService, $stockService, $defaultWarehouse) {
        $stock = $stockService->getAvailableQuantity($product->id, (int) $defaultWarehouse);
        $imageUrl = filled($product->image)
            ? (str_starts_with($product->image, 'http') ? $product->image : asset('storage/'.$product->image))
            : null;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku ?? '',
            'barcode' => $product->barcode ?? '',
            'brand' => $product->brand ?? '',
            'color' => $product->color ?? '',
            'size' => $product->size ?? '',
            'category_id' => $product->product_category_id,
            'category_name' => $product->category?->fullName() ?? '',
            'sale_price' => (float) $product->sale_price,
            'unit_id' => (int) $product->unit_id,
            'unit' => $unitService->saleUnitAbbreviation($product),
            'stock' => $stock,
            'image' => $imageUrl,
        ];
    })->values();

    $clothCategories = ProductCategory::query()
        ->whereIn('id', $products->pluck('product_category_id')->filter()->unique())
        ->with('parent:id,name')
        ->orderBy('name')
        ->get(['id', 'name', 'parent_id']);

    $clothBrands = $products->pluck('brand')->filter()->unique()->sort()->values();

    if ($isEdit) {
        $sale->loadMissing('lines.product');
    }

    $initialCart = old('lines');
    if (! is_array($initialCart) || $initialCart === []) {
        $initialCart = $isEdit
            ? $sale->lines->map(fn ($line) => [
                'product_id' => $line->product_id,
                'name' => $line->product?->name ?? 'Product',
                'sku' => $line->product?->sku ?? '',
                'size' => $line->product?->size ?? '',
                'color' => $line->product?->color ?? '',
                'quantity' => (float) $line->quantity,
                'unit_id' => (int) $line->unit_id,
                'unit_price' => (float) $line->unit_price,
                'discount_amount' => (float) $line->discount_amount,
            ])->values()->all()
            : [];
    }
@endphp

@include('sales.cloth.partials.styles')

<div class="cloth-pos" id="cloth-pos-app">
    <form
        id="cloth-pos-form"
        method="POST"
        action="{{ $isEdit ? route('sales.update', $sale) : route('sales.store') }}"
        autocomplete="off"
        class="cloth-pos__shell"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="visually-hidden" aria-hidden="true">
            <input type="hidden" name="_form_token" value="{{ old('_form_token', (string) \Illuminate\Support\Str::uuid()) }}">
            <input type="hidden" name="customer_id" id="cloth-pos-customer-id" value="{{ $defaultCustomerId === 'walk-in' ? $walkInCustomerId : $defaultCustomerId }}">
            <input type="hidden" name="warehouse_id" id="cloth-pos-warehouse-id" value="{{ $defaultWarehouse }}">
            <input type="hidden" name="sale_date" id="cloth-pos-sale-date" value="{{ old('sale_date', $isEdit ? $sale->sale_date->format('Y-m-d') : now()->format('Y-m-d')) }}">
            <input type="hidden" name="due_date" value="{{ old('due_date', $isEdit && $sale->due_date ? $sale->due_date->format('Y-m-d') : '') }}">
            <input type="hidden" name="customer_reference" value="{{ old('customer_reference', $isEdit ? $sale->customer_reference : '') }}">
            <input type="hidden" name="payment_mode" id="cloth-pos-payment-mode" value="{{ old('payment_mode', $isEdit ? $sale->payment_mode->value : 'cash') }}">
            <input type="hidden" name="paid_amount" id="cloth-pos-paid-amount" value="{{ old('paid_amount', $isEdit ? $sale->paid_amount : 0) }}">
            <input type="hidden" name="payment_reference" id="cloth-pos-payment-reference" value="{{ old('payment_reference', '') }}">
            <input type="hidden" name="loading_charges" value="0">
            <input type="hidden" name="transport_charges" value="0">
            <input type="hidden" name="notes" id="cloth-pos-notes" value="">
            <input type="hidden" name="terms" value="">
            <input type="hidden" name="discount" id="cloth-pos-invoice-discount" value="{{ old('discount', $isEdit ? $sale->discount_amount : 0) }}">
            <input type="hidden" name="tax" id="cloth-pos-tax" value="{{ old('tax', $isEdit ? $sale->tax_amount : 0) }}">
            <div id="cloth-pos-lines"></div>
        </div>

    <header class="cloth-pos__topbar">
        <div class="cloth-pos__brand">
            <span class="cloth-pos__brand-icon"><i class="bi bi-bag-heart-fill"></i></span>
            <div>
                <div>Cloth Shop POS</div>
                <div class="small fw-normal text-muted">{{ $isEdit ? $sale->sale_number : ($nextInvoiceNumber ?? 'New sale') }}</div>
            </div>
        </div>
        <div class="cloth-pos__topbar-actions">
            <button type="button" class="btn btn-sm btn-outline-warning" id="cloth-pos-hold-open-btn" title="Hold order">
                <i class="bi bi-pause-circle me-1"></i>Hold
                <span class="badge bg-warning text-dark ms-1 d-none" id="cloth-pos-held-badge">0</span>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="cloth-pos-clear-btn" title="Clear cart">
                <i class="bi bi-trash"></i>
            </button>
            <a href="{{ route('sales.create') }}" class="btn btn-sm btn-outline-primary" id="cloth-pos-new-sale-btn" title="New sale">
                <i class="bi bi-plus-lg me-1"></i>New
            </a>
            @if ($isEdit)
                <a href="{{ route('sales.show', $sale) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-eye"></i>
                </a>
            @else
                <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-list-ul"></i>
                </a>
            @endif
        </div>
        <div class="cloth-pos__meta d-none d-lg-flex">
            <label class="d-inline-flex align-items-center gap-1 mb-0">
                <i class="bi bi-building"></i>
                <select id="cloth-pos-warehouse-select" class="form-select form-select-sm border-0 bg-transparent p-0" style="width: auto;">
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected((string) $defaultWarehouse === (string) $warehouse->id)>
                            {{ $warehouse->name }}
                        </option>
                    @endforeach
                </select>
            </label>
        </div>
    </header>

    <div class="cloth-pos__layout">
        <section class="cloth-pos__catalog" aria-label="Product catalog">
            <div class="cloth-pos__toolbar">
                <div class="cloth-pos__search-bar">
                    <div class="cloth-pos__field cloth-pos__field--barcode">
                        <label class="cloth-pos__field-label" for="cloth-pos-barcode">
                            <i class="bi bi-upc-scan me-1"></i>Barcode scanner
                        </label>
                        <div class="input-group input-group-lg cloth-pos__input-group">
                            <span class="input-group-text cloth-pos__input-addon">
                                <i class="bi bi-upc-scan" aria-hidden="true"></i>
                            </span>
                            <input
                                type="text"
                                id="cloth-pos-barcode"
                                class="form-control cloth-pos__barcode-input"
                                placeholder="Scan or type barcode / SKU"
                                autocomplete="off"
                                inputmode="numeric"
                                aria-label="Barcode scanner"
                            >
                            <span class="input-group-text cloth-pos__input-hint d-none d-md-flex">
                                <kbd>Enter</kbd>
                            </span>
                        </div>
                    </div>

                    <div class="cloth-pos__field-row">
                        <div class="cloth-pos__field cloth-pos__field--search flex-grow-1">
                            <label class="cloth-pos__field-label" for="cloth-pos-search">
                                <i class="bi bi-search me-1"></i>Search products
                            </label>
                            <div class="input-group cloth-pos__input-group">
                                <span class="input-group-text cloth-pos__input-addon">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                </span>
                                <input
                                    type="search"
                                    id="cloth-pos-search"
                                    class="form-control"
                                    placeholder="Name, brand, color, size…"
                                    autocomplete="off"
                                    aria-label="Search products"
                                >
                            </div>
                        </div>

                        <div class="cloth-pos__field cloth-pos__field--filter">
                            <label class="cloth-pos__field-label" for="cloth-pos-category">Category</label>
                            <select id="cloth-pos-category" class="form-select cloth-pos__filter-select">
                                <option value="">All categories</option>
                                @foreach ($clothCategories as $category)
                                    <option value="{{ $category->id }}">{{ $category->fullName() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="cloth-pos__field cloth-pos__field--filter">
                            <label class="cloth-pos__field-label" for="cloth-pos-brand">Brand</label>
                            <select id="cloth-pos-brand" class="form-select cloth-pos__filter-select">
                                <option value="">All brands</option>
                                @foreach ($clothBrands as $brand)
                                    <option value="{{ $brand }}">{{ $brand }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="cloth-pos__field cloth-pos__field--filter cloth-pos__field--clear">
                            <label class="cloth-pos__field-label d-none d-md-block">&nbsp;</label>
                            <button type="button" class="btn btn-outline-secondary cloth-pos__clear-btn" id="cloth-pos-clear-filters" title="Clear filters">
                                <i class="bi bi-x-lg"></i>
                                <span class="d-none d-xl-inline ms-1">Clear</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="cloth-pos__grid-wrap">
                <div class="cloth-pos__grid" id="cloth-pos-product-grid"></div>
                <div id="cloth-pos-empty-state" class="text-center text-muted py-5 d-none">
                    <i class="bi bi-inbox display-6 d-block mb-2 opacity-50"></i>
                    No products match your filters.
                </div>
            </div>
        </section>

        <aside class="cloth-pos__sidebar" aria-label="Cart and checkout">
            <div class="cloth-pos__customer position-relative">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <label for="cloth-pos-customer-search" class="mb-0">Customer</label>
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" data-bs-toggle="modal" data-bs-target="#cloth-pos-customer-modal">
                        <i class="bi bi-person-plus"></i> Add
                    </button>
                </div>
                <div class="input-group input-group-sm">
                    <input
                        type="text"
                        id="cloth-pos-customer-search"
                        class="form-control"
                        placeholder="Walk-in or search customer…"
                        value="{{ $defaultCustomerId === 'walk-in' ? bilingual_en('sales.walk_in') : ($selectedCustomer?->name ?? '') }}"
                        autocomplete="off"
                    >
                    <button type="button" class="btn btn-outline-secondary" id="cloth-pos-walk-in-btn" title="Walk-in customer">
                        <i class="bi bi-person-walking"></i>
                    </button>
                </div>
                <div class="cloth-pos__customer-meta d-none mt-2" id="cloth-pos-customer-meta"></div>
                <div class="cloth-pos__customer-results list-group d-none" id="cloth-pos-customer-results"></div>
            </div>

            <div class="cloth-pos__cart-header">
                <span class="fw-semibold">Cart</span>
                <span class="cloth-pos__cart-pill" id="cloth-pos-cart-pill">0</span>
            </div>

            <div class="cloth-pos__cart" id="cloth-pos-cart">
                <div class="cloth-pos__cart-empty" id="cloth-pos-cart-empty">
                    <i class="bi bi-cart3"></i>
                    Cart is empty<br>
                    <small>Scan a barcode or tap a product</small>
                </div>
                <div id="cloth-pos-cart-lines"></div>
            </div>

            <div class="cloth-pos__checkout">
                <div class="cloth-pos__totals">
                    <div class="cloth-pos__totals-row">
                        <span>Subtotal</span>
                        <span id="cloth-pos-subtotal">Rs 0</span>
                    </div>
                    <div class="cloth-pos__totals-row">
                        <label for="cloth-pos-invoice-discount-input">Invoice discount</label>
                        <input type="number" id="cloth-pos-invoice-discount-input" class="form-control" min="0" step="0.01" value="0">
                    </div>
                    <div class="cloth-pos__totals-row">
                        <label for="cloth-pos-tax-input">Tax</label>
                        <input type="number" id="cloth-pos-tax-input" class="form-control" min="0" step="0.01" value="0">
                    </div>
                    <div class="cloth-pos__totals-row cloth-pos__grand-total">
                        <span>Grand Total</span>
                        <span id="cloth-pos-grand-total">Rs 0</span>
                    </div>
                </div>

                <div class="mb-2">
                    <div class="cloth-pos__payment-preview">
                        <div class="small text-secondary">Payment method</div>
                        <div class="fw-semibold" id="cloth-pos-payment-label">Cash — Full payment</div>
                    </div>
                </div>

                <div class="cloth-pos__actions">
                    <button type="button" class="cloth-pos__btn-checkout" id="cloth-pos-checkout-btn">
                        <i class="bi bi-credit-card-2-front me-1"></i>
                        Pay <span id="cloth-pos-pay-btn-total">Rs 0</span>
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="cloth-pos__btn-print flex-fill" id="cloth-pos-print-btn">
                            <i class="bi bi-printer me-1"></i>Print
                        </button>
                        @if ($isEdit)
                            <button type="button" class="cloth-pos__btn-secondary flex-fill" id="cloth-pos-save-edit-btn">
                                <i class="bi bi-save me-1"></i>Save
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </aside>
    </div>
    </form>
</div>

@include('sales.cloth.partials.receipt')
@include('sales.cloth.partials.payment-modal')
@include('sales.cloth.partials.customer-modal')
@include('sales.cloth.partials.hold-drawer')

@push('scripts')
    @include('sales.cloth.partials.scripts', [
        'clothCatalog' => $clothCatalog,
        'walkInCustomerId' => $walkInCustomerId,
        'isEdit' => $isEdit,
        'initialCart' => $initialCart,
        'initialDiscount' => old('discount', $isEdit ? $sale->discount_amount : 0),
        'initialTax' => old('tax', $isEdit ? $sale->tax_amount : 0),
    ])
    @if ($errors->any())
        <script>window.CLOTH_POS_ERRORS = @json($errors->getMessages());</script>
    @endif
@endpush
