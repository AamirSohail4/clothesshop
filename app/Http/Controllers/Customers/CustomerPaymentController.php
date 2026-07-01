<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customers\StoreCustomerPaymentRequest;
use App\Models\Customer;
use App\Models\Payment;
use App\Services\Customers\CustomerPaymentNumberService;
use App\Services\Customers\CustomerPaymentService;
use App\Services\Customers\PaymentReceiptViewData;
use App\Services\Sales\CustomerCreditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class CustomerPaymentController extends Controller
{
    public function __construct(
        protected CustomerPaymentService $paymentService,
        protected CustomerCreditService $customerCreditService,
    ) {}

    public function create(): View
    {
        $selectedCustomer = null;
        $customerId = (int) request()->query('customer_id');

        if ($customerId > 0) {
            $selectedCustomer = Customer::query()
                ->where('is_active', true)
                ->find($customerId);
        }

        return view('customers.payments.create', [
            'customers' => Customer::query()
                ->active()
                ->where(fn ($query) => $query
                    ->where('phone', '!=', '0000000000')
                    ->orWhereNull('phone'))
                ->orderBy('name')
                ->get(['id', 'name', 'phone', 'balance']),
            'selectedCustomer' => $selectedCustomer,
            'nextInvoiceNumber' => app(CustomerPaymentNumberService::class)->preview(
                old('payment_date', now()->toDateString())
            ),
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
            'number' => app(CustomerPaymentNumberService::class)->preview($date ?: null),
        ]);
    }

    public function store(StoreCustomerPaymentRequest $request): RedirectResponse
    {
        try {
            $payment = $this->paymentService->receivePayment($request->paymentData());

            return redirect()
                ->route('customers.show', $payment->party_id)
                ->with('payment_saved', [
                    'message' => "Payment {$payment->number} saved. Customer balance updated.",
                    'payment_id' => $payment->id,
                ]);
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('customers.payments.create', ['customer_id' => $request->input('customer_id')])
                ->withInput()
                ->with('error', $e->getMessage() ?: 'Could not record payment.');
        }
    }

    public function receipt(Payment $payment): View|RedirectResponse
    {
        if ($payment->party_type->value !== 'customer') {
            abort(404);
        }

        $data = app(PaymentReceiptViewData::class)->forPayment($payment);

        return view('customers.payments.receipt', $data);
    }

    public function thermalReceipt(Payment $payment): View|RedirectResponse
    {
        if ($payment->party_type->value !== 'customer') {
            abort(404);
        }

        $data = app(PaymentReceiptViewData::class)->forPayment($payment);

        return view('customers.payments.thermal-receipt', $data);
    }
}
