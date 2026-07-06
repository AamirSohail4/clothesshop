<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreCategoryRequest;
use App\Http\Requests\Inventory\UpdateCategoryRequest;
use App\Models\ProductCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = ProductCategory::query()
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->withCount('products')->orderBy('name')])
            ->withCount('products')
            ->orderBy('name')
            ->paginate(20);

        return view('inventory.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('inventory.categories.create', $this->formData());
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = ProductCategory::query()->create($request->categoryData());

        $redirectUrl = $request->input('redirect');
        if ($redirectUrl && ! str_starts_with($redirectUrl, url('/'))) {
            $redirectUrl = null;
        }

        $redirect = $redirectUrl
            ? redirect($redirectUrl)
            : redirect()->route('inventory.categories.index');

        return $redirect->with('success', __('inventory.category_created', ['name' => $category->name]));
    }

    public function edit(ProductCategory $category): View
    {
        return view('inventory.categories.edit', [
            ...$this->formData(),
            'category' => $category,
        ]);
    }

    public function update(UpdateCategoryRequest $request, ProductCategory $category): RedirectResponse
    {
        $category->update($request->categoryData());

        return redirect()
            ->route('inventory.categories.index')
            ->with('success', __('inventory.category_updated', ['name' => $category->name]));
    }

    public function destroy(ProductCategory $category): RedirectResponse
    {
        if ($category->isInUse()) {
            return redirect()
                ->route('inventory.categories.index')
                ->with('error', __('inventory.category_in_use'));
        }

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('inventory.categories.index')
            ->with('success', __('inventory.category_deleted', ['name' => $name]));
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(): array
    {
        return [
            'parentCategories' => ProductCategory::query()
                ->whereNull('parent_id')
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }
}
