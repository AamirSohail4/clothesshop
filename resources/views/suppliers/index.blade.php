<x-erp.layout :title="bilingual_en('suppliers.title')">
    <x-erp.page-header title-key="suppliers.title" subtitle-key="suppliers.subtitle">
        <x-slot:actions>
            <a href="{{ route('suppliers.create') }}" class="btn btn-erp-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>
                <x-erp.bilingual-label key="suppliers.add_supplier" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>
    <x-erp.alerts />
    <x-erp.card>
        <x-erp.data-table :header-keys="['erp.name', 'suppliers.company', 'erp.phone', 'suppliers.balance', 'erp.status', 'erp.actions']" empty-key="suppliers.no_suppliers">
            @forelse ($suppliers as $supplier)
                <tr>
                    <td>
                        <a href="{{ route('suppliers.show', $supplier) }}" class="fw-semibold text-decoration-none">
                            {{ $supplier->name }}
                        </a>
                    </td>
                    <td>{{ $supplier->company_name ?? '—' }}</td>
                    <td class="erp-col-phone">{{ $supplier->phone ?? '—' }}</td>
                    <td class="text-end">Rs {{ number_format((float) $supplier->balance, 0) }}</td>
                    <td>
                        <x-erp.badge :color="$supplier->isActive() ? 'success' : 'secondary'">
                            {{ $supplier->status ?? ($supplier->is_active ? 'active' : 'inactive') }}
                        </x-erp.badge>
                    </td>
                    <td class="text-end">
                        <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-sm btn-outline-secondary">
                            <x-erp.bilingual-label key="erp.edit" />
                        </a>
                    </td>
                </tr>
            @empty
            @endforelse
        </x-erp.data-table>
        @if ($suppliers->hasPages())
            <div class="p-3 border-top">{{ $suppliers->links() }}</div>
        @endif
    </x-erp.card>
</x-erp.layout>
