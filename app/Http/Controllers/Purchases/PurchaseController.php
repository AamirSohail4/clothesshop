<?php

namespace App\Http\Controllers\Purchases;

use App\Http\Controllers\Controller;
use App\Http\Requests\Purchases\StorePurchaseRequest;
use App\Http\Requests\Purchases\VoidPurchaseRequest;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\Purchases\PurchaseInvoiceNumberService;
use App\Services\Purchases\PurchaseInvoiceViewData;
use App\Services\Purchases\PurchaseListService;
use App\Services\Purchases\PurchaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PurchaseController extends Controller
{
    public function __construct(
        protected PurchaseService $purchaseService,
        protected PurchaseListService $purchaseListService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->purchaseListService->filters($request);

        $purchases = $this->purchaseListService->query($request)
            ->paginate(15)
            ->withQueryString();

        return view('purchases.index', [
            'purchases' => $purchases,
            'filters' => $filters,
            'suppliers' => Supplier::query()->active()->orderBy('name')->get(['id', 'name']),
            'sortColumn' => $filters['sort'],
            'sortDir' => $filters['dir'],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $purchases = $this->purchaseListService->query($request)->get();
        $rows = $this->purchaseListService->csvRows($purchases);
        $filename = 'purchases-export-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(): View
    {
        return view('purchases.create', [
            'suppliers' => Supplier::query()->active()->orderBy('name')->get(),
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(),
            'nextInvoiceNumber' => app(PurchaseInvoiceNumberService::class)->preview(old('purchase_date')),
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
            'number' => app(PurchaseInvoiceNumberService::class)->preview($date ?: null),
        ]);
    }

    public function store(StorePurchaseRequest $request): RedirectResponse
    {
        try {
            $purchase = $this->purchaseService->storePurchase($request->purchaseData());

            return redirect()
                ->route('purchases.show', $purchase)
                ->with('success', "Purchase {$purchase->invoice_no} saved. Stock updated.");
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('purchases.create')
                ->withInput()
                ->with('error', $e->getMessage() ?: 'Could not save purchase.');
        }
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['items.product.unit', 'items.product.saleUnit', 'items.unit', 'supplier', 'warehouse', 'supplierPayments', 'creator']);

        return view('purchases.show', [
            'purchase' => $purchase,
            'canVoid' => auth()->user()?->canVoidPurchases() && ! $purchase->isVoided(),
        ]);
    }

    public function void(VoidPurchaseRequest $request, Purchase $purchase): RedirectResponse
    {
        try {
            $purchase = $this->purchaseService->voidPurchase($purchase);

            return redirect()
                ->route('purchases.show', $purchase)
                ->with('success', __('purchases.voided_success', ['invoice' => $purchase->invoice_no]));
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('purchases.show', $purchase)
                ->with('error', $e->getMessage() ?: __('purchases.void_failed'));
        }
    }

    public function invoice(Purchase $purchase): View
    {
        $data = app(PurchaseInvoiceViewData::class)->forPurchase($purchase);

        return view('purchases.invoice', $data);
    }

    public function thermalInvoice(Purchase $purchase): View
    {
        $data = app(PurchaseInvoiceViewData::class)->forPurchase($purchase);

        return view('purchases.thermal-invoice', $data);
    }
}
