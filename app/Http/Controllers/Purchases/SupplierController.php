<?php

namespace App\Http\Controllers\Purchases;

use App\Http\Controllers\Controller;
use App\Http\Requests\Purchases\DeleteSupplierRequest;
use App\Http\Requests\Purchases\StoreSupplierRequest;
use App\Http\Requests\Purchases\UpdateSupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        $suppliers = Supplier::query()
            ->orderBy('name')
            ->paginate(20);

        return view('suppliers.index', compact('suppliers'));
    }

    public function create(): View
    {
        return view('suppliers.create');
    }

    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::query()->create($request->supplierData());

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('success', "Supplier {$supplier->name} created.");
    }

    public function show(Supplier $supplier): View
    {
        $supplier->load([
            'purchases' => fn ($query) => $query->latest('purchase_date')->limit(10),
            'ledgerEntries' => fn ($query) => $query->latest('entry_date')->limit(20),
        ]);

        return view('suppliers.show', compact('supplier'));
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->supplierData());

        return redirect()
            ->route('suppliers.show', $supplier)
            ->with('success', 'Supplier updated.');
    }

    public function destroy(DeleteSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists()) {
            return redirect()
                ->route('suppliers.index')
                ->with('error', 'Cannot delete supplier with purchase history.');
        }

        $supplier->delete();

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier deleted.');
    }
}
