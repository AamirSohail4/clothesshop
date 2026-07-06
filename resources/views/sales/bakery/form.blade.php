@php
    use App\Models\ProductCategory;
    use App\Services\ProductUnitService;
    use App\Services\Sales\WalkInCustomerService;
    use App\Services\StockService;

    $isEdit = isset($sale);
    $unitService = app(ProductUnitService::class);
    $stockService = app(StockService::class);
    $walkInCustomerId = app(WalkInCustomerService::class)->id();
    $defaultWarehouse = old('warehouse_id', $warehouses->firstWhere('is_default', true)?->id ?? $warehouses->first()?->id);

    $products->load(['category:id,name']);

    $bakeryCatalog = $products->map(function ($product) use ($unitService, $stockService, $defaultWarehouse) {
        $stock = $stockService->getAvailableQuantity($product->id, (int) $defaultWarehouse);
        $imageUrl = filled($product->image)
            ? (str_starts_with($product->image, 'http') ? $product->image : asset('storage/'.$product->image))
            : null;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'category_id' => $product->product_category_id,
            'category_name' => $product->category?->name ?? 'Other',
            'sale_price' => (float) $product->sale_price,
            'unit_id' => (int) $product->unit_id,
            'stock' => $stock,
            'image' => $imageUrl,
        ];
    })->values();

    $bakeryCategories = ProductCategory::query()
        ->whereIn('id', $products->pluck('product_category_id')->filter()->unique())
        ->orderBy('name')
        ->get(['id', 'name']);

    $categoryIcons = [
        'tea' => 'bi-cup-hot',
        'coffee' => 'bi-cup-straw',
        'cake' => 'bi-cake2',
        'bread' => 'bi-basket2',
        'pizza' => 'bi-circle-half',
        'burger' => 'bi-egg-fried',
        'sandwich' => 'bi-layers',
        'drinks' => 'bi-droplet',
        'desserts' => 'bi-stars',
        'dessert' => 'bi-stars',
        'pastry' => 'bi-heart',
        'snacks' => 'bi-bag',
    ];
@endphp

@include('sales.bakery.partials.styles')

<div class="bakery-pos" id="bakery-pos-app">
    <form
        id="bakery-pos-form"
        method="POST"
        action="{{ $isEdit ? route('sales.update', $sale) : route('sales.store') }}"
        autocomplete="off"
        class="bakery-pos__shell"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="visually-hidden" aria-hidden="true">
            <input type="hidden" name="_form_token" value="{{ old('_form_token', (string) \Illuminate\Support\Str::uuid()) }}">
            <input type="hidden" name="customer_id" value="{{ $walkInCustomerId }}">
            <input type="hidden" name="warehouse_id" id="bakery-pos-warehouse-id" value="{{ $defaultWarehouse }}">
            <input type="hidden" name="sale_date" value="{{ old('sale_date', $isEdit ? $sale->sale_date->format('Y-m-d') : now()->format('Y-m-d')) }}">
            <input type="hidden" name="due_date" value="">
            <input type="hidden" name="customer_reference" value="">
            <input type="hidden" name="payment_mode" id="bakery-pos-payment-mode" value="cash">
            <input type="hidden" name="paid_amount" id="bakery-pos-paid-amount" value="0">
            <input type="hidden" name="payment_reference" id="bakery-pos-payment-reference" value="">
            <input type="hidden" name="loading_charges" value="0">
            <input type="hidden" name="transport_charges" value="0">
            <input type="hidden" name="notes" id="bakery-pos-notes" value="">
            <input type="hidden" name="terms" value="">
            <input type="hidden" name="discount" id="bakery-pos-discount-hidden" value="0">
            <input type="hidden" name="tax" id="bakery-pos-tax-hidden" value="0">
            <div id="bakery-pos-lines"></div>
        </div>

        <header class="bakery-pos__topbar">
            <div class="bakery-pos__brand">
                <span class="bakery-pos__brand-icon"><i class="bi bi-shop"></i></span>
                <span>Bakery POS</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="small text-muted d-none d-md-inline">
                    <i class="bi bi-receipt me-1"></i>{{ $nextInvoiceNumber ?? '—' }}
                </span>
                <select id="bakery-pos-warehouse-select" class="form-select form-select-sm" style="width: auto;">
                    @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected((string) $defaultWarehouse === (string) $warehouse->id)>
                            {{ $warehouse->name }}
                        </option>
                    @endforeach
                </select>
                <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-list-ul"></i>
                </a>
            </div>
        </header>

        <div class="bakery-pos__layout">
            <nav class="bakery-pos__categories" id="bakery-pos-categories" aria-label="Categories">
                <button type="button" class="bakery-pos__category-btn active" data-category="">
                    <i class="bi bi-grid-fill"></i>
                    <span>All</span>
                </button>
                @foreach ($bakeryCategories as $category)
                    @php
                        $iconKey = strtolower($category->name);
                        $icon = $categoryIcons[$iconKey] ?? 'bi-tag';
                    @endphp
                    <button type="button" class="bakery-pos__category-btn" data-category="{{ $category->id }}">
                        <i class="bi {{ $icon }}"></i>
                        <span>{{ $category->name }}</span>
                    </button>
                @endforeach
            </nav>

            <section class="bakery-pos__catalog" aria-label="Products">
                <div class="bakery-pos__catalog-header">
                    <h2 class="bakery-pos__catalog-title" id="bakery-pos-category-title">All Items</h2>
                    <div class="bakery-pos__search-wrap">
                        <i class="bi bi-search"></i>
                        <input type="search" id="bakery-pos-search" class="form-control form-control-sm bakery-pos__search" placeholder="Search menu…">
                    </div>
                </div>
                <div class="bakery-pos__grid-wrap">
                    <div class="bakery-pos__grid" id="bakery-pos-grid"></div>
                    <div id="bakery-pos-empty" class="bakery-pos__cart-empty d-none">
                        <i class="bi bi-emoji-frown display-6 d-block mb-2"></i>
                        No items in this category.
                    </div>
                </div>
            </section>

            <aside class="bakery-pos__cart" aria-label="Cart">
                <div class="bakery-pos__cart-header">
                    <h3 class="bakery-pos__cart-title">Order</h3>
                    <span class="bakery-pos__cart-count" id="bakery-pos-item-count">0 items</span>
                </div>

                <div class="bakery-pos__cart-body" id="bakery-pos-cart-body">
                    <div class="bakery-pos__cart-empty" id="bakery-pos-cart-empty">
                        <i class="bi bi-basket display-6 d-block mb-2 opacity-50"></i>
                        Tap a product to start
                    </div>
                    <div id="bakery-pos-cart-lines"></div>
                </div>

                <div class="bakery-pos__totals">
                    <div class="bakery-pos__totals-row">
                        <span>Subtotal</span>
                        <span id="bakery-pos-subtotal">Rs 0</span>
                    </div>
                    <div class="bakery-pos__totals-row">
                        <label for="bakery-pos-discount">Discount</label>
                        <input type="number" id="bakery-pos-discount" class="form-control form-control-sm" min="0" step="0.01" value="0">
                    </div>
                    <div class="bakery-pos__totals-row">
                        <label for="bakery-pos-tax">Tax</label>
                        <input type="number" id="bakery-pos-tax" class="form-control form-control-sm" min="0" step="0.01" value="0">
                    </div>
                    <div class="bakery-pos__totals-row bakery-pos__grand">
                        <span>Grand Total</span>
                        <span id="bakery-pos-grand-total">Rs 0</span>
                    </div>
                </div>

                <div class="bakery-pos__payments" id="bakery-pos-payments">
                    <button type="button" class="bakery-pos__pay-btn active" data-mode="cash" data-split="false">
                        <i class="bi bi-cash-coin"></i>
                        Cash
                    </button>
                    <button type="button" class="bakery-pos__pay-btn" data-mode="bank" data-split="false" data-ref-label="Card auth code">
                        <i class="bi bi-credit-card"></i>
                        Card
                    </button>
                    <button type="button" class="bakery-pos__pay-btn" data-mode="bank" data-split="false" data-ref-label="Bank reference">
                        <i class="bi bi-bank"></i>
                        Bank
                    </button>
                    <button type="button" class="bakery-pos__pay-btn" data-mode="cash" data-split="true">
                        <i class="bi bi-pie-chart"></i>
                        Split
                    </button>
                </div>

                <div class="bakery-pos__split-panel d-none" id="bakery-pos-ref-panel">
                    <label class="form-label small mb-0" id="bakery-pos-ref-label">Payment reference</label>
                    <input type="text" id="bakery-pos-ref-input" class="form-control form-control-sm" placeholder="Transaction / auth code">
                </div>

                <div class="bakery-pos__split-panel d-none" id="bakery-pos-split-panel">
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small mb-0">Cash</label>
                            <input type="number" id="bakery-pos-split-cash" class="form-control form-control-sm" min="0" step="0.01" value="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-0">Card / Bank</label>
                            <input type="number" id="bakery-pos-split-card" class="form-control form-control-sm" min="0" step="0.01" value="0">
                        </div>
                        <div class="col-12">
                            <input type="text" id="bakery-pos-split-ref" class="form-control form-control-sm" placeholder="Card / bank reference (optional)">
                        </div>
                    </div>
                </div>

                <div class="bakery-pos__footer">
                    <div class="bakery-pos__footer-row">
                        <button type="button" class="bakery-pos__btn bakery-pos__btn--hold" id="bakery-pos-hold-btn">
                            <i class="bi bi-pause-circle me-1"></i>Hold
                        </button>
                        <button type="button" class="bakery-pos__btn" id="bakery-pos-resume-btn">
                            <i class="bi bi-play-circle me-1"></i>Resume
                        </button>
                        <button type="button" class="bakery-pos__btn" id="bakery-pos-clear-btn">
                            <i class="bi bi-trash me-1"></i>Clear
                        </button>
                        <button type="button" class="bakery-pos__btn" id="bakery-pos-print-btn">
                            <i class="bi bi-printer me-1"></i>Print
                        </button>
                    </div>
                    <button type="button" class="bakery-pos__btn bakery-pos__btn--primary" id="bakery-pos-checkout-btn">
                        <i class="bi bi-bag-check-fill me-1"></i>Checkout
                    </button>
                </div>
            </aside>
        </div>
    </form>
</div>

@include('sales.bakery.partials.receipt')

@push('scripts')
    @include('sales.bakery.partials.scripts', [
        'bakeryCatalog' => $bakeryCatalog,
        'bakeryCategories' => $bakeryCategories,
    ])
@endpush
