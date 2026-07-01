<?php

namespace App\Http\Controllers\Sales;

use App\Enums\PaymentMode;
use App\Enums\RefundType;
use App\Enums\SaleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\StoreSaleReturnRequest;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Services\Sales\SaleReturnNumberService;
use App\Services\Sales\SaleReturnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class SaleReturnController extends Controller
{
    public function __construct(
        protected SaleReturnService $saleReturnService,
        protected SaleReturnNumberService $numberService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $customerId = $request->input('customer_id');

        $returns = SaleReturn::query()
            ->with(['sale', 'customer', 'warehouse'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('number', 'like', "%{$search}%")
                        ->orWhereHas('sale', fn ($saleQuery) => $saleQuery->where('sale_number', 'like', "%{$search}%"));
                });
            })
            ->when(filled($dateFrom), fn ($query) => $query->whereDate('return_date', '>=', $dateFrom))
            ->when(filled($dateTo), fn ($query) => $query->whereDate('return_date', '<=', $dateTo))
            ->when(filled($customerId), fn ($query) => $query->where('customer_id', $customerId))
            ->orderByDesc('return_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('sales.returns.index', [
            'returns' => $returns,
            'filters' => [
                'search' => $search,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'customer_id' => $customerId,
            ],
            'customers' => Customer::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function create(Request $request): View
    {
        $sale = null;
        $returnableLines = collect();

        if ($request->filled('sale_id')) {
            $sale = $this->saleReturnService->findReturnableSale((int) $request->input('sale_id'));

            if ($sale) {
                $returnableLines = $this->saleReturnService->returnableLinesForSale($sale);
            }
        }

        return view('sales.returns.create', [
            'sale' => $sale,
            'returnableLines' => $returnableLines,
            'nextReturnNumber' => $this->numberService->preview(),
            'defaultReturnDate' => now()->toDateString(),
            'refundTypes' => RefundType::cases(),
            'defaultRefundType' => old(
                'refund_type',
                $sale ? $this->suggestedRefundType($sale)->value : RefundType::AdjustBalance->value
            ),
        ]);
    }

    public function store(StoreSaleReturnRequest $request): RedirectResponse
    {
        try {
            $saleReturn = $this->saleReturnService->storeReturn($request->returnData());

            return redirect()
                ->route('sales.returns.show', $saleReturn)
                ->with('success', "Sale return {$saleReturn->number} recorded successfully.");
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('sales.returns.create', ['sale_id' => $request->input('sale_id')])
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('sales.returns.create', ['sale_id' => $request->input('sale_id')])
                ->withInput()
                ->with('error', 'Could not save sale return. Please review your entries and try again.');
        }
    }

    public function show(SaleReturn $saleReturn): View
    {
        $saleReturn->load([
            'sale',
            'customer',
            'warehouse',
            'lines.product',
            'lines.unit',
            'creator',
        ]);

        return view('sales.returns.show', [
            'saleReturn' => $saleReturn,
        ]);
    }

    public function lookupSale(Request $request): JsonResponse
    {
        $term = trim((string) $request->input('q', ''));

        if ($term === '') {
            return response()->json(['message' => 'Enter an invoice number to search.'], 422);
        }

        $sale = Sale::query()
            ->with(['customer', 'warehouse'])
            ->where('sale_number', 'like', "%{$term}%")
            ->whereNotIn('status', [SaleStatus::Draft, SaleStatus::Cancelled])
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->first();

        if (! $sale) {
            return response()->json(['message' => 'No confirmed sale found for that invoice number.'], 404);
        }

        $returnableLines = $this->saleReturnService->returnableLinesForSale($sale);

        if ($returnableLines->isEmpty()) {
            return response()->json([
                'message' => 'This sale has no items left to return.',
                'sale' => $this->salePayload($sale),
            ], 422);
        }

        return response()->json([
            'sale' => $this->salePayload($sale),
            'lines' => $returnableLines,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function salePayload(Sale $sale): array
    {
        return [
            'id' => $sale->id,
            'sale_number' => $sale->sale_number,
            'customer_name' => $sale->customer?->name ?? 'Walk-in',
            'sale_date' => $sale->sale_date?->format('d M Y'),
            'warehouse_name' => $sale->warehouse?->name,
            'grand_total' => (float) $sale->grand_total,
            'balance_due' => (float) $sale->balance_due,
            'payment_mode' => $sale->payment_mode->value,
            'default_refund_type' => $this->suggestedRefundType($sale)->value,
        ];
    }

    protected function suggestedRefundType(Sale $sale): RefundType
    {
        return match ($sale->payment_mode) {
            PaymentMode::Cash => RefundType::Cash,
            PaymentMode::Bank, PaymentMode::Cheque, PaymentMode::JazzCash, PaymentMode::EasyPaisa => RefundType::Bank,
            default => RefundType::AdjustBalance,
        };
    }
}
