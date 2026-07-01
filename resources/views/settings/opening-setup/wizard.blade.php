@php
    $formatMoney = fn ($amount) => 'Rs ' . number_format((float) $amount, 0);
    $currentStepDef = collect($steps)->firstWhere('number', $step);
@endphp

<x-erp.layout :title="bilingual_en('opening_setup.title')">
    <x-erp.page-header title-key="opening_setup.title" subtitle-key="opening_setup.subtitle">
        <x-slot:actions>
            <a href="{{ route('settings.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="opening_setup.back_to_settings" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card class="mb-3">
        <div class="p-3">
            <div class="d-flex flex-wrap gap-2 erp-opening-setup-steps">
                @foreach ($steps as $stepDef)
                    @php
                        $isActive = $stepDef['number'] === $step;
                        $isDone = $setup->current_step > $stepDef['number'];
                        $canVisit = $setup->current_step >= $stepDef['number'];
                    @endphp
                    @if ($canVisit)
                        <a href="{{ route('settings.opening-setup.wizard', ['step' => $stepDef['number']]) }}"
                           class="erp-opening-setup-step {{ $isActive ? 'is-active' : '' }} {{ $isDone ? 'is-done' : '' }}">
                            <span class="erp-opening-setup-step__num">{{ $stepDef['number'] }}</span>
                            <x-erp.bilingual-label :key="'opening_setup.step_'.$stepDef['key']" />
                        </a>
                    @else
                        <span class="erp-opening-setup-step is-locked">
                            <span class="erp-opening-setup-step__num">{{ $stepDef['number'] }}</span>
                            <x-erp.bilingual-label :key="'opening_setup.step_'.$stepDef['key']" />
                        </span>
                    @endif
                @endforeach
            </div>
            <p class="text-muted small mb-0 mt-3">
                @php $stepOfLabel = bilingual('opening_setup.step_of', replace: ['current' => $step, 'total' => count($steps)]); @endphp
                <x-erp.bilingual-label :en="$stepOfLabel['en']" :ur="$stepOfLabel['ur']" inline />
            </p>
        </div>
    </x-erp.card>

    <x-erp.card>
        <form method="POST"
              action="{{ route('settings.opening-setup.step') }}"
              class="p-3 erp-opening-setup-form"
              id="opening_setup_form">
            @csrf
            <input type="hidden" name="step" value="{{ $step }}">
            <input type="hidden" name="save_only" value="0" id="save_only_field">
            <input type="hidden" name="skip_step" value="0" id="skip_step_field">

            <h5 class="fw-semibold mb-1">
                <x-erp.bilingual-label :key="'opening_setup.step_'.$currentStepDef['key']" />
            </h5>
            <p class="text-muted mb-4">
                <x-erp.bilingual-label :key="'opening_setup.step_'.$currentStepDef['key'].'_help'" inline />
            </p>

            @if ($currentStepDef['optional'] ?? false)
                <p class="small text-muted mb-3">
                    <i class="bi bi-info-circle me-1"></i>
                    <x-erp.bilingual-label key="opening_setup.optional_step" inline />
                </p>
            @endif

            @switch($step)
                @case(1)
                    <div class="row g-3">
                        <div class="col-md-6 col-lg-4">
                            <x-erp.form-label key="opening_setup.go_live_date" for="go_live_date" />
                            <input type="date"
                                   id="go_live_date"
                                   name="go_live_date"
                                   class="form-control @error('go_live_date') is-invalid @enderror"
                                   value="{{ old('go_live_date', $setup->go_live_date?->format('Y-m-d')) }}"
                                   required>
                            @error('go_live_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    @break

                @case(2)
                    <div class="row g-3">
                        <div class="col-md-6 col-lg-4">
                            <x-erp.form-label key="opening_setup.opening_cash" for="opening_cash" />
                            <input type="number"
                                   id="opening_cash"
                                   name="opening_cash"
                                   class="form-control @error('opening_cash') is-invalid @enderror"
                                   step="0.01"
                                   min="0"
                                   value="{{ old('opening_cash', $setup->opening_cash) }}"
                                   required>
                            @error('opening_cash')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    @break

                @case(3)
                    <div class="row g-3">
                        <div class="col-md-6 col-lg-4">
                            <x-erp.form-label key="opening_setup.opening_bank" for="opening_bank" />
                            <input type="number"
                                   id="opening_bank"
                                   name="opening_bank"
                                   class="form-control @error('opening_bank') is-invalid @enderror"
                                   step="0.01"
                                   min="0"
                                   value="{{ old('opening_bank', $setup->opening_bank) }}"
                                   required>
                            @error('opening_bank')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    @break

                @case(4)
                    @include('settings.opening-setup.partials.stock-lines', [
                        'lines' => old('stock_lines', $setup->stock_lines ?? []),
                        'productUnits' => $productUnits,
                    ])
                    @break

                @case(5)
                    @include('settings.opening-setup.partials.customer-lines', [
                        'lines' => old('customer_lines', $setup->customer_lines ?? []),
                    ])
                    @break

                @case(6)
                    @include('settings.opening-setup.partials.supplier-lines', [
                        'lines' => old('supplier_lines', $setup->supplier_lines ?? []),
                    ])
                    @break

                @case(7)
                    @include('settings.opening-setup.partials.loan-lines', [
                        'lines' => old('loan_lines', $setup->loan_lines ?? []),
                    ])
                    @break

                @case(8)
                    @include('settings.opening-setup.partials.asset-lines', [
                        'lines' => old('fixed_asset_lines', $setup->fixed_asset_lines ?? []),
                    ])
                    @break
            @endswitch

            <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                @if ($step > 1)
                    <a href="{{ route('settings.opening-setup.wizard', ['step' => $step - 1]) }}"
                       class="btn btn-outline-secondary">
                        <x-erp.bilingual-label key="opening_setup.previous_step" />
                    </a>
                @endif

                <button type="submit" class="btn btn-primary" id="next_step_btn">
                    @if ($step >= count($steps))
                        <x-erp.bilingual-label key="opening_setup.review_title" />
                    @else
                        <x-erp.bilingual-label key="opening_setup.next_step" />
                    @endif
                </button>

                @if ($currentStepDef['optional'] ?? false)
                    <button type="button" class="btn btn-outline-primary" id="skip_step_btn">
                        <i class="bi bi-skip-forward me-1"></i>
                        <x-erp.bilingual-label key="opening_setup.skip_step" />
                    </button>
                @endif

                <button type="button" class="btn btn-outline-secondary" id="save_later_btn">
                    <x-erp.bilingual-label key="opening_setup.save_continue_later" />
                </button>
            </div>
        </form>
    </x-erp.card>

    @push('scripts')
        @php
            $openingSetupConfig = [
                'products' => $products->map(fn ($p) => [
                    'id' => $p->id,
                    'label' => $p->name.' ('.$p->sku.')',
                    'default_unit_id' => $p->unit_id,
                    'allowed_units' => $productUnits[$p->id] ?? [],
                ])->values(),
                'warehouses' => $warehouses->map(fn ($w) => ['id' => $w->id, 'label' => $w->name])->values(),
                'customers' => $customers->map(fn ($c) => ['id' => $c->id, 'label' => $c->name])->values(),
                'suppliers' => $suppliers->map(fn ($s) => ['id' => $s->id, 'label' => $s->name])->values(),
                'step' => $step,
            ];
        @endphp
        <script>
            window.OPENING_SETUP_CONFIG = @json($openingSetupConfig);
        </script>
        <script src="{{ asset('js/opening-setup-wizard.js') }}?v={{ filemtime(public_path('js/opening-setup-wizard.js')) }}"></script>
        <script src="{{ asset('js/opening-setup-stock.js') }}?v={{ filemtime(public_path('js/opening-setup-stock.js')) }}"></script>
    @endpush
</x-erp.layout>
