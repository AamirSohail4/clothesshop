@php
    $formatMoney = fn ($amount) => 'Rs ' . number_format((float) $amount, 0);
    $balance = max(0, (float) $sale->balance_due);
    $customerOutstanding = $customerCredit['outstanding_balance'] ?? 0;
    $isWalkInCustomer = $customerCredit['is_walk_in'] ?? ! $sale->customer;
    $badgeColor = match ($sale->status->color()) {
        'success' => 'success',
        'danger' => 'danger',
        'warning' => 'warning',
        'info' => 'info',
        default => 'secondary',
    };
@endphp

<x-erp.layout :title="$sale->number">
    <x-erp.page-header
        :title="$sale->number"
        :subtitle="bilingual_en('sales.sale_date_label').': '.$sale->sale_date->format('d M Y')"
    >
        <x-slot:actions>
            @if (auth()->user()?->isAdmin() && $sale->status !== \App\Enums\SaleStatus::Cancelled)
                <a href="{{ route('sales.edit', $sale) }}" class="btn btn-erp-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i>
                    <x-erp.bilingual-label key="erp.edit" />
                </a>
            @endif
            @if ($sale->status === \App\Enums\SaleStatus::Draft && auth()->user()?->isAdmin())
                <form method="POST" action="{{ route('sales.confirm', $sale) }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm" onclick="return confirm(@json(bilingual_en('sales.confirm_sale_confirm')))">
                        <i class="bi bi-check-circle me-1"></i>
                        <x-erp.bilingual-label key="sales.confirm" />
                    </button>
                </form>
            @endif
            @if ($sale->status !== \App\Enums\SaleStatus::Draft && $sale->status !== \App\Enums\SaleStatus::Cancelled)
                <a href="{{ route('sales.returns.create', ['sale_id' => $sale->id]) }}" class="btn btn-outline-warning btn-sm">
                    <i class="bi bi-arrow-return-left me-1"></i>
                    <x-erp.bilingual-label key="sales.return" />
                </a>
                <a href="{{ route('sales.invoice', $sale) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                    <i class="bi bi-printer me-1"></i>
                    <x-erp.bilingual-label key="sales.a4_invoice" />
                </a>
                <a href="{{ route('sales.invoice.thermal', $sale) }}?auto=1" class="btn btn-outline-secondary btn-sm" target="_blank">
                    <i class="bi bi-receipt-cutoff me-1"></i>
                    <x-erp.bilingual-label key="sales.thermal" />
                </a>
            @endif
            <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="sales.back_to_list" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <x-erp.stat-card label-key="erp.status" :value="$sale->status->label()" icon="bi-flag" :variant="$badgeColor === 'success' ? 'success' : 'primary'" />
        </div>
        <div class="col-md-3">
            <x-erp.stat-card label-key="erp.total" :value="$formatMoney($sale->total)" icon="bi-cash" variant="primary" />
        </div>
        <div class="col-md-3">
            <x-erp.stat-card label-key="sales.paid_amount" :value="$formatMoney($sale->paid_amount)" icon="bi-wallet2" variant="success" />
        </div>
        <div class="col-md-3">
            <x-erp.stat-card label-key="sales.invoice_balance" :value="$formatMoney($balance)" icon="bi-hourglass" variant="{{ $balance > 0 ? 'warning' : 'success' }}" />
        </div>
    </div>

    @if ($customerCredit && ! $isWalkInCustomer)
        <div class="alert alert-{{ $customerOutstanding > 0 ? 'warning' : 'success' }} mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <strong><x-erp.bilingual-label key="sales.customer_remaining_balance" inline /></strong>
                    <span class="{{ $customerOutstanding > 0 ? 'text-danger' : 'text-success' }} fw-semibold">
                        {{ $formatMoney($customerOutstanding) }}
                    </span>
                    <span class="text-muted small ms-2"><x-erp.bilingual-label key="sales.after_this_invoice" inline /></span>
                </div>
                <div class="small text-muted">
                    <x-erp.bilingual-label key="sales.last_payment" inline />: {{ $customerCredit['last_payment_date_formatted'] ?? '—' }}
                    · <x-erp.bilingual-label key="sales.last_purchase" inline />: {{ $customerCredit['last_purchase_date_formatted'] ?? '—' }}
                </div>
            </div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <x-erp.card title-key="sales.customer_and_payment">
                <div class="p-3">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.customer" inline /></dt>
                        <dd class="col-sm-8">{{ $sale->customer?->name ?? bilingual_en('sales.walk_in') }}</dd>
                        @if ($customerCredit && ! $isWalkInCustomer)
                            <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.remaining_balance" inline /></dt>
                            <dd class="col-sm-8 fw-semibold {{ $customerOutstanding > 0 ? 'text-danger' : 'text-success' }}">
                                {{ $formatMoney($customerOutstanding) }}
                            </dd>
                            <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.last_payment" inline /></dt>
                            <dd class="col-sm-8">{{ $customerCredit['last_payment_date_formatted'] ?? '—' }}</dd>
                            <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.last_purchase" inline /></dt>
                            <dd class="col-sm-8">{{ $customerCredit['last_purchase_date_formatted'] ?? '—' }}</dd>
                        @endif
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.warehouse" inline /></dt>
                        <dd class="col-sm-8">{{ $sale->warehouse?->name }}</dd>
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.payment_mode" inline /></dt>
                        <dd class="col-sm-8">{{ $sale->payment_mode->label() }}</dd>
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.payment_type" inline /></dt>
                        <dd class="col-sm-8">
                            @php
                                $paymentType = app(\App\Services\Sales\SalePaymentService::class)->resolvePaymentType($sale);
                            @endphp
                            <x-erp.badge :color="$paymentType->badgeColor()">{{ $paymentType->label() }}</x-erp.badge>
                        </dd>
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.payment_status" inline /></dt>
                        <dd class="col-sm-8">{{ ucfirst($sale->payment_status) }}</dd>
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.created_by" inline /></dt>
                        <dd class="col-sm-8">{{ $sale->creator?->name ?? '—' }}</dd>
                    </dl>
                </div>
            </x-erp.card>
        </div>
        <div class="col-lg-6">
            <x-erp.card title-key="sales.amounts">
                <div class="p-3">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.subtotal" inline /></dt>
                        <dd class="col-sm-8">{{ $formatMoney($sale->subtotal) }}</dd>
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.discount" inline /></dt>
                        <dd class="col-sm-8">{{ $formatMoney($sale->discount) }}</dd>
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.tax" inline /></dt>
                        <dd class="col-sm-8">{{ $formatMoney($sale->tax) }}</dd>
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="erp.total" inline /></dt>
                        <dd class="col-sm-8 fw-bold">{{ $formatMoney($sale->grand_total) }}</dd>
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.paid_amount" inline /></dt>
                        <dd class="col-sm-8">{{ $formatMoney($sale->paid_amount) }}</dd>
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.remaining_balance" inline /></dt>
                        <dd class="col-sm-8 fw-semibold {{ (float) $sale->balance_due > 0 ? 'text-danger' : 'text-success' }}">
                            {{ $formatMoney($sale->balance_due) }}
                        </dd>
                        @if ((float) $sale->paid_amount > (float) $sale->grand_total)
                            <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.advance_balance" inline /></dt>
                            <dd class="col-sm-8 text-info fw-semibold">
                                {{ $formatMoney((float) $sale->paid_amount - (float) $sale->grand_total) }}
                            </dd>
                        @endif
                    </dl>
                </div>
            </x-erp.card>
        </div>
    </div>

    <x-erp.card title-key="sales.line_items">
        <x-erp.data-table :header-keys="['sales.product', 'sales.qty', 'sales.unit', 'sales.unit_price', 'sales.line_total']">
            @foreach ($sale->lines as $line)
                <tr>
                    <td>{{ $line->product_name ?? $line->product?->name }}</td>
                    <td class="text-end">{{ number_format((float) $line->quantity, 3) }}</td>
                    <td>{{ $line->unitAbbreviation() }}</td>
                    <td class="text-end">{{ $formatMoney($line->unit_price) }}</td>
                    <td class="text-end fw-semibold">{{ $formatMoney($line->line_total) }}</td>
                </tr>
            @endforeach
        </x-erp.data-table>
    </x-erp.card>

    @if ($sale->salePayments->isNotEmpty())
        <x-erp.card title-key="sales.payments_received" class="mt-3">
            <x-erp.data-table :header-keys="['sales.payment_no', 'sales.mode', 'erp.reference', 'erp.amount', 'erp.date']">
                @foreach ($sale->salePayments as $payment)
                    <tr>
                        <td>{{ $payment->payment_number }}</td>
                        <td>{{ $payment->payment_mode->label() }}</td>
                        <td>{{ $payment->reference_no ?? '—' }}</td>
                        <td class="text-end fw-semibold">{{ $formatMoney($payment->amount) }}</td>
                        <td class="text-end">{{ $payment->payment_date?->format('d M Y') }}</td>
                    </tr>
                @endforeach
            </x-erp.data-table>
        </x-erp.card>
    @endif

    @if ($sale->notes)
        <x-erp.card title-key="sales.notes" class="mt-3">
            <div class="p-3">{{ $sale->notes }}</div>
        </x-erp.card>
    @endif
</x-erp.layout>
