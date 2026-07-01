<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\Sales\CustomerCreditService;
use Illuminate\View\View;

class CustomerProfileController extends Controller
{
    public function __construct(
        protected CustomerCreditService $customerCreditService,
    ) {}

    public function show(Customer $customer): View
    {
        $customer->load([
            'sales' => fn ($query) => $query
                ->where('status', '!=', \App\Enums\SaleStatus::Cancelled)
                ->latest('sale_date')
                ->latest('id')
                ->limit(10),
            'ledgerEntries' => fn ($query) => $query
                ->latest('entry_date')
                ->latest('id')
                ->limit(10),
            'payments' => fn ($query) => $query
                ->latest('payment_date')
                ->latest('id')
                ->limit(10),
        ]);

        $profile = $this->customerCreditService->profile($customer->fresh());

        return view('customers.show', [
            'customer' => $customer,
            'profile' => $profile,
        ]);
    }
}
