<x-erp.layout :title="bilingual_en('inventory.categories_title')">
    <x-erp.page-header title-key="inventory.categories_title" subtitle-key="inventory.categories_subtitle">
        <x-slot:actions>
            <a href="{{ route('inventory.categories.create') }}" class="btn btn-erp-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>
                <x-erp.bilingual-label key="inventory.add_category" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card class="mb-3">
        <div class="p-3 small text-muted border-bottom">
            <x-erp.bilingual-label key="inventory.categories_hierarchy_help" />
        </div>
    </x-erp.card>

    <x-erp.card>
        <x-erp.data-table :header-keys="['inventory.category_name', 'inventory.parent_category', 'erp.status', 'inventory.products_using', 'erp.actions']" :align-center="[2]" empty-key="inventory.no_categories">
            @forelse ($categories as $parent)
                @include('inventory.categories.partials.row', ['category' => $parent, 'isChild' => false])
                @foreach ($parent->children as $child)
                    @include('inventory.categories.partials.row', ['category' => $child, 'isChild' => true, 'parentName' => $parent->name])
                @endforeach
            @empty
            @endforelse
        </x-erp.data-table>

        @if ($categories->hasPages())
            <div class="p-3 border-top">{{ $categories->links() }}</div>
        @endif
    </x-erp.card>
</x-erp.layout>
