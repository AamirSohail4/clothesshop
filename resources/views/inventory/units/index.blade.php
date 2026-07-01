<x-erp.layout :title="bilingual_en('inventory.units_title')">
    <x-erp.page-header title-key="inventory.units_title" subtitle-key="inventory.units_subtitle">
        <x-slot:actions>
            <a href="{{ route('inventory.units.create') }}" class="btn btn-erp-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>
                <x-erp.bilingual-label key="inventory.add_unit" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card>
        <x-erp.data-table :header-keys="['inventory.unit_name', 'inventory.unit_abbreviation', 'inventory.products_using', 'erp.actions']" :align-center="[1]" empty-key="inventory.no_units">
            @forelse ($units as $unit)
                @php
                    $usageCount = $unit->stock_products_count + $unit->sale_unit_products_count;
                @endphp
                <tr>
                    <td class="fw-semibold">{{ $unit->name }}</td>
                    <td class="text-center"><code>{{ $unit->abbreviation }}</code></td>
                    <td class="text-end">{{ number_format($usageCount) }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('inventory.units.edit', $unit) }}" class="btn btn-sm btn-outline-secondary">
                            <x-erp.bilingual-label key="erp.edit" />
                        </a>
                        @if ($usageCount === 0)
                            <form method="POST" action="{{ route('inventory.units.destroy', $unit) }}" class="d-inline"
                                  onsubmit="return confirm(@json(bilingual_en('inventory.confirm_delete_unit')));">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <x-erp.bilingual-label key="erp.delete" />
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
            @endforelse
        </x-erp.data-table>

        @if ($units->hasPages())
            <div class="p-3 border-top">{{ $units->links() }}</div>
        @endif
    </x-erp.card>
</x-erp.layout>
