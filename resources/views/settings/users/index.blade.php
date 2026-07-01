<x-erp.layout :title="bilingual_en('settings.users_title')">
    <x-erp.page-header title-key="settings.users_title" subtitle-key="settings.users_subtitle">
        <x-slot:actions>
            <a href="{{ route('settings.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="settings.back_to_settings" />
            </a>
            <a href="{{ route('settings.users.create') }}" class="btn btn-erp-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>
                <x-erp.bilingual-label key="settings.add_user" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card>
        <x-erp.data-table :header-keys="['erp.name', 'settings.email', 'settings.role', 'erp.actions']" empty-key="settings.no_users">
            @forelse ($users as $user)
                <tr>
                    <td class="fw-semibold">{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>
                        <x-erp.badge color="primary">
                            <x-erp.bilingual-label :key="$user->role->labelKey()" inline />
                        </x-erp.badge>
                    </td>
                    <td class="text-end">
                        <a href="{{ route('settings.users.edit', $user) }}" class="btn btn-sm btn-outline-secondary">
                            <x-erp.bilingual-label key="erp.edit" />
                        </a>
                    </td>
                </tr>
            @empty
            @endforelse
        </x-erp.data-table>
        @if ($users->hasPages())
            <div class="p-3 border-top">{{ $users->links() }}</div>
        @endif
    </x-erp.card>
</x-erp.layout>
