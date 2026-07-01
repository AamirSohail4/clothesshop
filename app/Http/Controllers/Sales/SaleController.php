<?php

namespace App\Http\Controllers\Sales;

use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Sales\Concerns\HandlesSaleResponses;
use App\Http\Requests\Sales\DeleteSaleRequest;
use App\Http\Requests\Sales\StoreSaleRequest;
use App\Http\Requests\Sales\UpdateSaleRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Warehouse;
use App\Services\SaleService;
use App\Services\Sales\CustomerCreditService;
use App\Services\Sales\InvoiceViewData;
use App\Services\Sales\SaleInvoiceNumberService;
use App\Services\Sales\SalesListService;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SaleController extends Controller
{
    use HandlesSaleResponses;

    public function __construct(
        protected SaleService $saleService,
        protected StockService $stockService,
        protected SalesListService $salesListService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->salesListService->filters($request);

        $sales = $this->salesListService->query($request)
            ->paginate(15)
            ->withQueryString();

        $customers = Customer::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('sales.index', [
            'sales' => $sales,
            'filters' => $filters,
            'customers' => $customers,
            'statuses' => SaleStatus::cases(),
            'sortColumn' => $filters['sort'],
            'sortDir' => $filters['dir'],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $sales = $this->salesListService->query($request)->get();
        $rows = $this->salesListService->csvRows($sales);
        $filename = 'sales-export-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function destroy(DeleteSaleRequest $request, Sale $sale): RedirectResponse
    {
        $saleNumber = $sale->sale_number;

        try {
            $this->saleService->softDelete($sale);

            return redirect()
                ->route('sales.index')
                ->with('success', "Sale {$saleNumber} deleted. Stock and ledger were reversed where applicable.");
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('sales.index')
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('sales.index')
                ->with('error', 'Could not delete sale.');
        }
    }

    public function create(): View
    {
        $options = $this->formOptions();
        $oldCustomerId = old('customer_id');

        return view('sales.create', [
            ...$options,
            'customers' => collect(),
            'selectedCustomer' => $oldCustomerId
                ? Customer::query()->find($oldCustomerId, ['id', 'name', 'phone', 'address', 'balance', 'credit_limit'])
                : null,
            'nextInvoiceNumber' => app(SaleInvoiceNumberService::class)->preview(old('sale_date')),
        ]);
    }

    public function nextInvoiceNumber(Request $request): JsonResponse
    {
        $date = $request->query('date');

        if ($date !== null && $date !== '') {
            $request->validate([
                'date' => ['date'],
            ]);
        }

        return response()->json([
            'number' => app(SaleInvoiceNumberService::class)->preview($date ?: null),
        ]);
    }

    public function store(StoreSaleRequest $request): RedirectResponse
    {
        if ($this->isDuplicateSaleSubmission($request->input('_form_token'))) {
            return $this->redirectDuplicateSubmission('sales.index');
        }

        try {
            $sale = $this->saleService->storeSale($request->saleData());
            $this->markSaleSubmissionProcessed($request->input('_form_token'));

            return redirect()
                ->route('sales.show', $sale)
                ->with('success', "Sale {$sale->sale_number} saved successfully. Stock updated and invoice generated.");
        } catch (Throwable $e) {
            return $this->redirectSaleSaveFailed($e, 'sales.create');
        }
    }

    public function show(Sale $sale): View
    {
        $sale->load(['items.product.unit', 'items.unit', 'customer', 'warehouse', 'creator', 'salePayments']);

        $customerCredit = null;

        if ($sale->customer) {
            $customerCredit = app(CustomerCreditService::class)->profile($sale->customer->fresh());
        }

        return view('sales.show', compact('sale', 'customerCredit'));
    }

    public function invoice(Sale $sale): View|RedirectResponse
    {
        if ($sale->status === SaleStatus::Cancelled) {
            return redirect()
                ->route('sales.show', $sale)
                ->with('error', 'Cancelled sales cannot be invoiced.');
        }

        $data = app(InvoiceViewData::class)->forSale($sale);

        return view('invoices.print', $data);
    }

    public function thermalInvoice(Sale $sale): View|RedirectResponse
    {
        if ($sale->status === SaleStatus::Cancelled) {
            return redirect()
                ->route('sales.show', $sale)
                ->with('error', 'Cancelled sales cannot be invoiced.');
        }

        $data = app(InvoiceViewData::class)->forSale($sale);

        return view('invoices.thermal', $data);
    }

    public function edit(Sale $sale): View|RedirectResponse
    {
        if (! auth()->user()?->canEditSales()) {
            return redirect()
                ->route('sales.show', $sale)
                ->with('error', __('sales.edit_not_allowed'));
        }

        if ($sale->status === SaleStatus::Cancelled) {
            return redirect()
                ->route('sales.show', $sale)
                ->with('error', 'Cancelled sales cannot be edited.');
        }

        $sale->load(['lines.product', 'customer', 'saleNotes', 'salePayments']);

        return view('sales.edit', [
            'sale' => $sale,
            ...$this->formOptions(),
            'nextInvoiceNumber' => $sale->sale_number,
        ]);
    }

    public function update(UpdateSaleRequest $request, Sale $sale): RedirectResponse
    {
        if ($this->isDuplicateSaleSubmission($request->input('_form_token'))) {
            return redirect()
                ->route('sales.show', $sale)
                ->with('success', 'This sale was already updated.');
        }

        try {
            if ($sale->status === SaleStatus::Draft) {
                $sale = $this->saleService->updateDraft($request->saleData(), $sale);
                $this->markSaleSubmissionProcessed($request->input('_form_token'));

                return $this->handlePostSave($sale, $request->input('action', 'save'));
            }

            $sale = $this->saleService->updateConfirmedSale($request->saleData(), $sale);
            $this->markSaleSubmissionProcessed($request->input('_form_token'));

            return redirect()
                ->route('sales.show', $sale)
                ->with('success', "Sale {$sale->sale_number} updated. Stock, ledger, and payments adjusted.");
        } catch (Throwable $e) {
            return $this->redirectSaleSaveFailed(
                $e,
                'sales.edit',
                'Could not update sale. Please review your entries and try again.',
                ['sale' => $sale],
            );
        }
    }

    public function confirm(Sale $sale): RedirectResponse
    {
        if ($sale->status !== SaleStatus::Draft) {
            return redirect()
                ->route('sales.show', $sale)
                ->with('error', 'Only draft sales can be confirmed.');
        }

        try {
            $this->saleService->calculateTotals($sale);
            $this->saleService->confirm($sale->fresh());

            return redirect()
                ->route('sales.show', $sale)
                ->with('success', "Sale {$sale->number} confirmed. Stock updated.");
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('sales.edit', $sale)
                ->with('error', $e->getMessage());
        }
    }

    public function productInfo(Request $request, Product $product): JsonResponse
    {
        $warehouseId = (int) $request->query('warehouse_id');

        if (! $warehouseId) {
            return response()->json(['error' => 'Warehouse required'], 422);
        }

        $product->loadMissing('unit');

        $available = $this->stockService->getAvailableQuantity($product->id, $warehouseId);

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'sale_price' => (float) $product->sale_price,
            'available' => $available,
            'unit' => $product->unit?->abbreviation ?? '',
        ]);
    }

    protected function handlePostSave(Sale $sale, string $action): RedirectResponse
    {
        if ($action === 'confirm') {
            try {
                $this->saleService->confirm($sale->fresh());

                return redirect()
                    ->route('sales.show', $sale)
                    ->with('success', "Sale {$sale->number} saved and confirmed.");
            } catch (InvalidArgumentException $e) {
                return redirect()
                    ->route('sales.edit', $sale)
                    ->with('error', $e->getMessage());
            }
        }

        return redirect()
            ->route('sales.edit', $sale)
            ->with('success', "Draft {$sale->number} saved.");
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'customers' => Customer::query()
                ->where('is_active', true)
                ->where(fn ($query) => $query
                    ->where('phone', '!=', '0000000000')
                    ->orWhereNull('phone'))
                ->orderBy('name')
                ->get(['id', 'name', 'phone', 'address', 'balance', 'credit_limit']),
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'is_default']),
            'products' => Product::query()
                ->where('is_active', true)
                ->with(['unit:id,abbreviation', 'saleUnit:id,abbreviation'])
                ->orderBy('name')
                ->get(),
            'paymentModes' => collect(PaymentMode::cases())
                ->filter(fn (PaymentMode $mode) => $mode->isCustomerSelectable())
                ->values()
                ->all(),
        ];
    }
}
