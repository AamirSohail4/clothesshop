<tr>
    <td class="{{ $isChild ? 'ps-4' : 'fw-semibold' }}">
        @if ($isChild)
            <span class="text-muted me-1">↳</span>
        @endif
        {{ $category->name }}
    </td>
    <td>
        @if ($isChild)
            {{ $parentName ?? $category->parent?->name ?? '—' }}
        @else
            <span class="text-muted">—</span>
        @endif
    </td>
    <td class="text-center">
        @if ($category->is_active)
            <span class="badge text-bg-success">{{ bilingual_en('inventory.active') }}</span>
        @else
            <span class="badge text-bg-secondary">{{ bilingual_en('inventory.inactive') }}</span>
        @endif
    </td>
    <td class="text-end">{{ number_format($category->products_count) }}</td>
    <td class="text-end text-nowrap">
        <a href="{{ route('inventory.categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary">
            <x-erp.bilingual-label key="erp.edit" />
        </a>
        @if (! $category->isInUse())
            <form method="POST" action="{{ route('inventory.categories.destroy', $category) }}" class="d-inline"
                  onsubmit="return confirm(@json(bilingual_en('inventory.confirm_delete_category')));">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <x-erp.bilingual-label key="erp.delete" />
                </button>
            </form>
        @endif
    </td>
</tr>
