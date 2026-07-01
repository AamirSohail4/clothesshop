@php
    use App\Enums\BusinessType;
@endphp

<x-erp.layout :title="bilingual_en('business_configuration.title')">
    <x-erp.page-header title-key="business_configuration.title" subtitle-key="business_configuration.subtitle">
        <x-slot:actions>
            <a href="{{ route('settings.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="settings.back_to_settings" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card>
        <form method="POST" action="{{ route('settings.business-configuration.update') }}" enctype="multipart/form-data" class="p-3">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-6">
                    <x-erp.form-label key="business_configuration.business_name" for="business_name" :required="true" />
                    <input type="text" name="business_name" id="business_name"
                           class="form-control @error('business_name') is-invalid @enderror"
                           value="{{ old('business_name', $configuration->business_name) }}" required>
                    @error('business_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <x-erp.form-label key="business_configuration.business_type" for="business_type" :required="true" />
                    <select name="business_type" id="business_type"
                            class="form-select @error('business_type') is-invalid @enderror" required>
                        @foreach (BusinessType::options() as $type)
                            <option value="{{ $type->value }}" @selected(old('business_type', $configuration->business_type->value) === $type->value)>
                                {{ bilingual_en($type->labelKey()) }}
                            </option>
                        @endforeach
                    </select>
                    @error('business_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <x-erp.form-label key="business_configuration.currency" for="currency" :required="true" />
                    <select name="currency" id="currency" class="form-select @error('currency') is-invalid @enderror" required>
                        @foreach (['PKR', 'USD', 'EUR', 'GBP', 'AED', 'SAR', 'INR'] as $currency)
                            <option value="{{ $currency }}" @selected(old('currency', $configuration->currency) === $currency)>
                                {{ $currency }}
                            </option>
                        @endforeach
                    </select>
                    @error('currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <x-erp.form-label key="business_configuration.logo" for="logo" />
                    @if ($configuration->logoUrl())
                        <div class="mb-2">
                            <img src="{{ $configuration->logoUrl() }}" alt="{{ $configuration->business_name }}"
                                 class="img-thumbnail" style="max-height: 80px;">
                        </div>
                    @endif
                    <input type="file" name="logo" id="logo"
                           class="form-control @error('logo') is-invalid @enderror" accept="image/*">
                    <div class="form-text">
                        <x-erp.bilingual-label key="business_configuration.logo_help" />
                    </div>
                    @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <x-erp.form-label key="business_configuration.address" for="address" />
                    <textarea name="address" id="address" rows="3"
                              class="form-control @error('address') is-invalid @enderror">{{ old('address', $configuration->address) }}</textarea>
                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <x-erp.form-label key="business_configuration.phone" for="phone" />
                    <input type="text" name="phone" id="phone"
                           class="form-control @error('phone') is-invalid @enderror"
                           value="{{ old('phone', $configuration->phone) }}">
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <x-erp.form-label key="business_configuration.email" for="email" />
                    <input type="email" name="email" id="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email', $configuration->email) }}">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-erp-primary">
                        <i class="bi bi-check2 me-1"></i>
                        <x-erp.bilingual-label key="business_configuration.save" />
                    </button>
                    <a href="{{ route('settings.index') }}" class="btn btn-outline-secondary">
                        <x-erp.bilingual-label key="erp.cancel" />
                    </a>
                </div>
            </div>
        </form>
    </x-erp.card>
</x-erp.layout>
