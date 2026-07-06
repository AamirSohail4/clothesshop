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
