@php
    use App\Enums\UserRole;
    $isEdit = isset($user);
    $action = $isEdit ? route('settings.users.update', $user) : route('settings.users.store');
@endphp

<x-erp.layout :title="bilingual_en($isEdit ? 'settings.edit_user' : 'settings.add_user')">
    <x-erp.page-header :title-key="$isEdit ? 'settings.edit_user' : 'settings.add_user'">
        <x-slot:actions>
            <a href="{{ route('settings.users.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="settings.back_to_users" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card>
        <form method="POST" action="{{ $action }}" class="p-3">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <x-erp.form-label key="erp.name" for="name" :required="true" />
                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $user->name ?? '') }}" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <x-erp.form-label key="settings.email" for="email" :required="true" />
                    <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email', $user->email ?? '') }}" required autocomplete="username">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <x-erp.form-label key="settings.role" for="role" :required="true" />
                    <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" required
                            @if ($isEdit && auth()->id() === $user->id) disabled @endif>
                        @foreach (UserRole::assignable() as $role)
                            <option value="{{ $role->value }}" @selected(old('role', $user->role->value ?? UserRole::Manager->value) === $role->value)>
                                {{ bilingual_en($role->labelKey()) }}
                            </option>
                        @endforeach
                    </select>
                    @if ($isEdit && auth()->id() === $user->id)
                        <input type="hidden" name="role" value="{{ $user->role->value }}">
                        <div class="form-text">
                            <x-erp.bilingual-label key="settings.cannot_change_own_role_hint" />
                        </div>
                    @endif
                    @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <x-erp.form-label :key="$isEdit ? 'settings.new_password_optional' : 'settings.password'" for="password" :required="! $isEdit" />
                    <input type="password" name="password" id="password"
                           class="form-control @error('password') is-invalid @enderror"
                           @if (! $isEdit) required @endif autocomplete="new-password">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <x-erp.form-label key="settings.confirm_password" for="password_confirmation" :required="! $isEdit" />
                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control"
                           @if (! $isEdit) required @endif autocomplete="new-password">
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-erp-primary">
                        <i class="bi bi-check2 me-1"></i>
                        <x-erp.bilingual-label :key="$isEdit ? 'settings.update_user' : 'settings.save_user'" />
                    </button>
                    <a href="{{ route('settings.users.index') }}" class="btn btn-outline-secondary">
                        <x-erp.bilingual-label key="erp.cancel" />
                    </a>
                </div>
            </div>
        </form>
    </x-erp.card>
</x-erp.layout>
