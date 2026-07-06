<?php

namespace App\Http\Requests\Inventory;

use App\Models\ProductCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'exists:product_categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
            'redirect' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $parentId = $this->input('parent_id');
            if (! $parentId) {
                return;
            }

            $parent = ProductCategory::query()->find($parentId);
            if ($parent?->parent_id !== null) {
                $validator->errors()->add('parent_id', __('inventory.category_parent_must_be_top_level'));
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function categoryData(): array
    {
        $name = trim((string) $this->input('name'));

        return [
            'name' => $name,
            'parent_id' => $this->filled('parent_id') ? (int) $this->input('parent_id') : null,
            'slug' => $this->uniqueSlug($name, $this->filled('parent_id') ? (int) $this->input('parent_id') : null),
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
            'is_active' => in_array((string) $this->input('is_active', '1'), ['1', 'true', 'on', 'yes'], true),
        ];
    }

    protected function uniqueSlug(string $name, ?int $parentId = null): string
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

        while (ProductCategory::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
