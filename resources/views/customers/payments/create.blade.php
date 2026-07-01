@php
    $formatMoney = fn ($amount) => 'Rs '.number_format((float) $amount, 0);
    $selectedId = old('customer_id', $selectedCustomer?->id);
@endphp

<x-erp.layout :title="bilingual_en('customers.receive_payment_title')">
    <x-erp.page-header
        title-key="customers.receive_payment_title"
        subtitle-key="customers.receive_payment_subtitle"
    >
        <x-slot:actions>
            <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="customers.all_customers" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <x-erp.card title-key="customers.payment_details">
                <form method="POST" action="{{ route('customers.payments.store') }}" class="p-3" id="customer-payment-form">
                    @csrf

                    <div class="row g-3">
                        <div class="col-12">
                            <x-erp.form-label key="customers.customer" for="customer_id" :required="true" />
                            <select name="customer_id" id="customer_id" class="form-select @error('customer_id') is-invalid @enderror" required>
                                <option value="">{{ bilingual_en('customers.select_customer') }}</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}"
                                            data-balance="{{ (float) $customer->balance }}"
                                            @selected((string) $selectedId === (string) $customer->id)>
                                        {{ $customer->name }}@if($customer->phone) — {{ $customer->phone }}@endif
                                        ({{ bilingual_en('customers.remaining_in_option', ['amount' => $formatMoney($customer->balance)]) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('customer_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div id="customer-balance-hint" class="form-text text-muted mt-1"></div>
                        </div>

                        <div class="col-md-6">
                            <x-erp.form-label key="customers.invoice_number" />
                            <div id="next-invoice-number" class="erp-invoice-number erp-invoice-number--compact">{{ $nextInvoiceNumber ?? 'RCP-'.now()->format('y-m').'-000001' }}</div>
                            <small class="text-muted">
                                <x-erp.bilingual-label key="purchases.auto_on_save" />
                            </small>
                        </div>

                        <div class="col-md-6">
                            <x-erp.form-label key="customers.payment_date" for="payment_date" :required="true" />
                            <input type="date" name="payment_date" id="payment_date"
                                   class="form-control @error('payment_date') is-invalid @enderror"
                                   value="{{ old('payment_date', now()->toDateString()) }}" required>
                            @error('payment_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <x-erp.form-label key="sales.payment_mode" for="mode" :required="true" />
                            <select name="mode" id="mode" class="form-select @error('mode') is-invalid @enderror" required>
                                <option value="cash" @selected(old('mode', 'cash') === 'cash')>{{ bilingual_en('enums.payment_mode.cash') }}</option>
                                <option value="bank" @selected(old('mode') === 'bank')>{{ bilingual_en('enums.payment_mode.bank') }}</option>
                            </select>
                            @error('mode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12 {{ old('mode') === 'bank' ? '' : 'd-none' }}" id="bank-reference-wrap">
                            <x-erp.form-label key="customers.bank_reference" for="reference_no" :required="true" />
                            <input type="text" name="reference_no" id="reference_no"
                                   class="form-control @error('reference_no') is-invalid @enderror"
                                   value="{{ old('reference_no') }}"
                                   placeholder="{{ bilingual_en('customers.bank_reference_placeholder') }}"
                                   @if(old('mode') === 'bank') required @endif>
                            @error('reference_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <x-erp.form-label key="customers.amount_received" for="amount" :required="true" />
                            <input type="number" name="amount" id="amount" step="0.01" min="0.01"
                                   class="form-control @error('amount') is-invalid @enderror"
                                   value="{{ old('amount') }}" required>
                            @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <x-erp.form-label key="erp.notes" for="notes" />
                            <textarea name="notes" id="notes" rows="2" class="form-control @error('notes') is-invalid @enderror"
                                      placeholder="{{ bilingual_en('customers.notes_placeholder') }}">{{ old('notes') }}</textarea>
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <div class="alert alert-info small mb-0">
                                <x-erp.bilingual-label key="customers.payment_allocation_info" />
                            </div>
                        </div>

                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check-lg me-1"></i>
                                <x-erp.bilingual-label key="customers.save_payment" />
                            </button>
                            <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">
                                <x-erp.bilingual-label key="erp.cancel" />
                            </a>
                        </div>
                    </div>
                </form>
            </x-erp.card>
        </div>
    </div>

    @push('scripts')
        <script>
            window.CUSTOMER_PAYMENT_CONFIG = {
                previewUrl: @json(route('customers.payments.next-invoice-number')),
            };
        </script>
        <script src="{{ asset('js/customer-payment-form.js') }}?v={{ filemtime(public_path('js/customer-payment-form.js')) }}"></script>
    @endpush
</x-erp.layout>
