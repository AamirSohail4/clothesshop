<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreUnitRequest;
use App\Http\Requests\Inventory\UpdateUnitRequest;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function index(): View
    {
        $units = Unit::query()
            ->withCount([
                'stockProducts as stock_products_count',
                'saleUnitProducts as sale_unit_products_count',
            ])
            ->orderBy('name')
            ->paginate(20);

        return view('inventory.units.index', compact('units'));
    }

    public function create(): View
    {
        return view('inventory.units.create');
    }

    public function store(StoreUnitRequest $request): RedirectResponse
    {
        $unit = Unit::query()->create($request->unitData());

        $redirectUrl = $request->input('redirect');
        if ($redirectUrl && ! str_starts_with($redirectUrl, url('/'))) {
            $redirectUrl = null;
        }

        $redirect = $redirectUrl
            ? redirect($redirectUrl)
            : redirect()->route('inventory.units.index');

        return $redirect->with('success', __('inventory.unit_created', ['name' => $unit->name]));
    }

    public function edit(Unit $unit): View
    {
        return view('inventory.units.edit', compact('unit'));
    }

    public function update(UpdateUnitRequest $request, Unit $unit): RedirectResponse
    {
        $unit->update($request->unitData());

        return redirect()
            ->route('inventory.units.index')
            ->with('success', __('inventory.unit_updated', ['name' => $unit->name]));
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        if ($unit->isInUse()) {
            return redirect()
                ->route('inventory.units.index')
                ->with('error', __('inventory.unit_in_use'));
        }

        $name = $unit->name;
        $unit->delete();

        return redirect()
            ->route('inventory.units.index')
            ->with('success', __('inventory.unit_deleted', ['name' => $name]));
    }
}
