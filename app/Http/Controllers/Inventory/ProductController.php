<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\DeleteProductRequest;
use App\Http\Requests\Inventory\StoreProductRequest;
use App\Http\Requests\Inventory\UpdateProductRequest;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function create(): View
    {
        return view('inventory.products.create', $this->formData());
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = Product::query()->create($request->productData());
        app(\App\Services\ProductUnitService::class)->syncConversions($product, $request->conversionRows());

        return redirect()
            ->route('inventory.products.edit', $product)
            ->with('success', __('inventory.product_created', ['name' => $product->name]));
    }

    public function edit(Product $product): View
    {
        $product->load(['unit', 'unitConversions.unit', 'category']);

        return view('inventory.products.edit', [
            ...$this->formData(),
            'product' => $product,
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->productData());
        app(\App\Services\ProductUnitService::class)->syncConversions($product, $request->conversionRows());

        return redirect()
            ->route('inventory.products.edit', $product)
            ->with('success', __('inventory.product_updated', ['name' => $product->name]));
    }

    public function destroy(DeleteProductRequest $request, Product $product): RedirectResponse
    {
        if ($product->isInUse()) {
            return redirect()
                ->route('inventory.products.edit', $product)
                ->with('error', __('inventory.product_in_use'));
        }

        $name = $product->name;
        $product->delete();

        return redirect()
            ->route('inventory.index')
            ->with('success', __('inventory.product_deleted', ['name' => $name]));
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'categories' => ProductCategory::query()->orderBy('name')->get(['id', 'name']),
            'units' => Unit::query()->orderBy('name')->get(['id', 'name', 'abbreviation']),
        ];
    }
}
