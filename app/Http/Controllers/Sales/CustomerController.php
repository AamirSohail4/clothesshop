<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\StoreCustomerRequest;
use App\Models\Customer;
use App\Services\Sales\CustomerCreditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(
        protected CustomerCreditService $customerCreditService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $phoneDigits = preg_replace('/\D+/', '', $search);

        $customers = Customer::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query
                ->where('phone', '!=', '0000000000')
                ->orWhereNull('phone'))
            ->when($search !== '', function ($query) use ($search, $phoneDigits) {
                $query->where(function ($inner) use ($search, $phoneDigits) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");

                    if ($phoneDigits !== '') {
                        $inner->orWhereRaw(
                            "REPLACE(REPLACE(REPLACE(REPLACE(phone, '-', ''), ' ', ''), '+', ''), '(', '') LIKE ?",
                            ["%{$phoneDigits}%"]
                        );
                    }
                });
            })
            ->when($search !== '', function ($query) use ($search, $phoneDigits) {
                $query->orderByRaw(
                    'CASE
                        WHEN name = ? THEN 0
                        WHEN phone = ? THEN 1
                        WHEN ? != "" AND REPLACE(REPLACE(REPLACE(REPLACE(phone, "-", ""), " ", ""), "+", ""), "(", "") = ? THEN 2
                        WHEN name LIKE ? THEN 3
                        ELSE 4
                    END',
                    [$search, $search, $phoneDigits, $phoneDigits, $search.'%']
                );
            }, fn ($query) => $query->orderBy('name'))
            ->limit(30)
            ->get(['id', 'name', 'phone', 'address', 'balance', 'credit_limit']);

        return response()->json([
            'data' => $customers->map(fn (Customer $customer) => $this->searchPayload($customer)),
        ]);
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = Customer::query()->create($request->customerData());

        return response()->json([
            'message' => 'Customer saved successfully.',
            'customer' => $this->customerPayload($customer),
        ], 201);
    }

    public function show(Customer $customer): JsonResponse
    {
        if (! $customer->is_active) {
            return response()->json(['error' => 'Customer not available'], 404);
        }

        return response()->json([
            'customer' => $this->customerPayload($customer),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function searchPayload(Customer $customer): array
    {
        return $this->customerCreditService->searchPayload($customer);
    }

    /**
     * @return array<string, mixed>
     */
    protected function customerPayload(Customer $customer): array
    {
        return $this->customerCreditService->profile($customer);
    }
}
