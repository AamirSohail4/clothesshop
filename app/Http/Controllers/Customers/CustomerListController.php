<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Services\Customers\CustomerListService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerListController extends Controller
{
    public function __construct(
        protected CustomerListService $customerListService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->customerListService->filters($request);

        $customers = $this->customerListService->query($request)
            ->paginate(20)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'filters' => $filters,
            'sortColumn' => $filters['sort'],
            'sortDir' => $filters['dir'],
        ]);
    }
}
