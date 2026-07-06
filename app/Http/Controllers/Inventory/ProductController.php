<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\DeleteProductRequest;
use App\Http\Requests\Inventory\StoreProductRequest;
use App\Http\Requests\Inventory\UpdateProductRequest;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Services\Inventory\ProductFormManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function create(): View
    {
        return view('inventory.products.create', $this->formData());
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->productData();
        $this->mergeProductImage($request, $data);
        $product = Product::query()->create($data);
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
        $data = $request->productData();
        $this->mergeProductImage($request, $data, $product);
        $product->update($data);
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
            'categoryTree' => ProductCategory::query()
                ->whereNull('parent_id')
                ->with(['children' => fn ($query) => $query->orderBy('name')])
                ->orderBy('name')
                ->get(),
            'units' => Unit::query()->orderBy('name')->get(['id', 'name', 'abbreviation']),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function mergeProductImage(StoreProductRequest|UpdateProductRequest $request, array &$data, ?Product $product = null): void
    {
        if (! app(ProductFormManager::class)->showsField('image')) {
            unset($data['image']);

            return;
        }

        if (! $request->hasFile('image')) {
            unset($data['image']);

            return;
        }

        /** @var UploadedFile $file */
        $file = $request->file('image');

        if ($product?->image) {
            Storage::disk('public')->delete($product->image);
        }

        $data['image'] = $file->store('products', 'public');
    }
}
