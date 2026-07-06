<?php

namespace App\Http\Requests\Inventory;

use App\Models\ProductCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasFullAccess() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var ProductCategory $category */
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'exists:product_categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            /** @var ProductCategory $category */
            $category = $this->route('category');
            $parentId = $this->input('parent_id');

            if (! $parentId) {
                return;
            }

            if ((int) $parentId === $category->id) {
                $validator->errors()->add('parent_id', __('inventory.category_cannot_be_own_parent'));

                return;
            }

            $parent = ProductCategory::query()->find($parentId);
            if ($parent?->parent_id !== null) {
                $validator->errors()->add('parent_id', __('inventory.category_parent_must_be_top_level'));
            }

            if ($category->children()->exists()) {
                $validator->errors()->add('parent_id', __('inventory.category_with_children_cannot_be_subcategory'));
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function categoryData(): array
    {
        /** @var ProductCategory $category */
        $category = $this->route('category');
        $name = trim((string) $this->input('name'));

        $data = [
            'name' => $name,
            'parent_id' => $this->filled('parent_id') ? (int) $this->input('parent_id') : null,
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
            'is_active' => in_array((string) $this->input('is_active', '1'), ['1', 'true', 'on', 'yes'], true),
        ];

        if ($name !== $category->name || (int) ($data['parent_id'] ?? 0) !== (int) ($category->parent_id ?? 0)) {
            $data['slug'] = $this->uniqueSlug($name, $category->id, $data['parent_id']);
        }

        return $data;
    }

    protected function uniqueSlug(string $name, int $ignoreId, ?int $parentId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'category';
        }

        if ($parentId) {
            $parent = ProductCategory::query()->find($parentId);
            if ($parent) {
                $base = Str::slug($parent->name).'-'.$base;
            }
        }

        $slug = $base;
        $suffix = 1;

        while (ProductCategory::query()->where('slug', $slug)->where('id', '!=', $ignoreId)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
