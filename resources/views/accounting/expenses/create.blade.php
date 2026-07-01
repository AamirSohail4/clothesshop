<x-erp.layout :title="bilingual_en('expenses.record_expense')">
    <x-erp.page-header title-key="expenses.record_expense" subtitle-key="expenses.subtitle">
        <x-slot:actions>
            <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="expenses.back_to_list" />
            </a>
            <a href="{{ route('ledger.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="expenses.general_ledger" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <x-erp.card title-key="expenses.expense_details">
                <form method="POST" action="{{ route('expenses.store') }}" class="p-3">
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-6">
                            <x-erp.form-label key="expenses.date" for="expense_date" :required="true" />
                            <input type="date" name="expense_date" id="expense_date"
                                   class="form-control @error('expense_date') is-invalid @enderror"
                                   value="{{ old('expense_date', now()->toDateString()) }}" required>
                            @error('expense_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <x-erp.form-label key="expenses.amount_rs" for="amount" :required="true" />
                            <input type="number" name="amount" id="amount" step="0.01" min="0.01"
                                   class="form-control @error('amount') is-invalid @enderror"
                                   value="{{ old('amount') }}" required>
                            @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <x-erp.form-label key="expenses.category" for="category" :required="true" />
                            <select name="category" id="category" class="form-select @error('category') is-invalid @enderror" required>
                                <option value="">{{ bilingual_en('expenses.select_category') }}</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                                @endforeach
                            </select>
                            @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <x-erp.form-label key="expenses.payment_method" for="payment_method" :required="true" />
                            <select name="payment_method" id="payment_method" class="form-select @error('payment_method') is-invalid @enderror" required>
                                <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>{{ bilingual_en('expenses.cash') }}</option>
                                <option value="bank" @selected(old('payment_method') === 'bank')>{{ bilingual_en('expenses.bank') }}</option>
                                <option value="cheque" @selected(old('payment_method') === 'cheque')>{{ bilingual_en('expenses.cheque') }}</option>
                            </select>
                            @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <x-erp.form-label key="expenses.description" for="description" :required="true" />
                            <textarea name="description" id="description" rows="3"
                                      class="form-control @error('description') is-invalid @enderror"
                                      placeholder="{{ bilingual_en('expenses.description_placeholder') }}" required>{{ old('description') }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12">
                            <x-erp.form-label key="expenses.reference_number" for="reference_number" />
                            <input type="text" name="reference_number" id="reference_number"
                                   class="form-control @error('reference_number') is-invalid @enderror"
                                   value="{{ old('reference_number') }}" placeholder="{{ bilingual_en('expenses.reference_placeholder') }}">
                            @error('reference_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-erp-primary">
                                <i class="bi bi-check-lg me-1"></i>
                                <x-erp.bilingual-label key="expenses.record_expense" />
                            </button>
                            <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">
                                <x-erp.bilingual-label key="erp.cancel" />
                            </a>
                        </div>
                    </div>
                </form>
            </x-erp.card>
        </div>
    </div>
</x-erp.layout>
