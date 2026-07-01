@php
    $formatMoney = fn ($amount) => 'Rs '.number_format((float) $amount, 2);
    $paymentMethodKey = match ($expense->payment_method) {
        'bank' => 'expenses.bank',
        'cheque' => 'expenses.cheque',
        default => 'expenses.cash',
    };
@endphp

<x-erp.layout :title="bilingual_en('expenses.expense_detail')">
    <x-erp.page-header
        :title="bilingual_en('expenses.expense_detail')"
        :subtitle="$expense->expense_date?->format('d M Y')"
    >
        <x-slot:actions>
            <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="expenses.back_to_list" />
            </a>
            <a href="{{ route('ledger.index', ['date_from' => $expense->expense_date?->toDateString(), 'date_to' => $expense->expense_date?->toDateString()]) }}"
               class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="expenses.general_ledger" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <x-erp.stat-card label-key="erp.amount" :value="$formatMoney($expense->amount)" icon="bi-cash-stack" variant="danger" />
        </div>
        <div class="col-md-4">
            <x-erp.stat-card label-key="expenses.category" :value="$expense->category" icon="bi-tag" variant="primary" />
        </div>
        <div class="col-md-4">
            <x-erp.stat-card
                label-key="expenses.payment_method"
                :value="bilingual_en($paymentMethodKey)"
                icon="bi-wallet2"
                variant="success"
            />
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <x-erp.card title-key="expenses.expense_details">
                <div class="p-3">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted">
                            <x-erp.bilingual-label key="expenses.date" />
                        </dt>
                        <dd class="col-sm-8">{{ $expense->expense_date?->format('d M Y') }}</dd>

                        <dt class="col-sm-4 text-muted">
                            <x-erp.bilingual-label key="expenses.description" />
                        </dt>
                        <dd class="col-sm-8">{{ $expense->description }}</dd>

                        <dt class="col-sm-4 text-muted">
                            <x-erp.bilingual-label key="expenses.reference_number" />
                        </dt>
                        <dd class="col-sm-8">{{ $expense->reference_number ?: '—' }}</dd>

                        <dt class="col-sm-4 text-muted">
                            <x-erp.bilingual-label key="expenses.recorded_by" />
                        </dt>
                        <dd class="col-sm-8">{{ $expense->creator?->name ?? '—' }}</dd>

                        <dt class="col-sm-4 text-muted">
                            <x-erp.bilingual-label key="expenses.recorded_at" />
                        </dt>
                        <dd class="col-sm-8 mb-0">{{ $expense->created_at?->format('d M Y h:i A') }}</dd>
                    </dl>
                </div>
            </x-erp.card>
        </div>
    </div>
</x-erp.layout>
