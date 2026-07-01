<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SaveOpeningSetupStepRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Services\OpeningSetup\OpeningSetupService;
use App\Services\ProductUnitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OpeningSetupController extends Controller
{
    public function __construct(
        protected OpeningSetupService $setupService,
    ) {}

    public function index(): View|RedirectResponse
    {
        $completed = $this->setupService->completed();

        if ($completed) {
            return redirect()->route('settings.opening-setup.show');
        }

        return redirect()->route('settings.opening-setup.wizard');
    }

    public function wizard(Request $request): View|RedirectResponse
    {
        $completed = $this->setupService->completed();

        if ($completed) {
            return redirect()->route('settings.opening-setup.show');
        }

        $setup = $this->setupService->draft() ?? $this->setupService->current();
        $step = min(
            max((int) $request->query('step', $setup->current_step), 1),
            OpeningSetupService::TOTAL_STEPS
        );

        $products = Product::query()
            ->with([
                'unit:id,abbreviation',
                'saleUnit:id,abbreviation',
                'unitConversions.unit:id,abbreviation',
            ])
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'unit_id', 'sale_unit_id', 'sale_unit_factor', 'sale_unit_price']);

        $unitService = app(ProductUnitService::class);

        return view('settings.opening-setup.wizard', [
            'setup' => $setup,
            'step' => $step,
            'steps' => $this->stepDefinitions(),
            'products' => $products,
            'productUnits' => $products->mapWithKeys(fn (Product $product) => [
                $product->id => $unitService->allowedUnits($product),
            ]),
            'warehouses' => Warehouse::query()->active()->orderBy('name')->get(['id', 'name', 'code']),
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name']),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function saveStep(SaveOpeningSetupStepRequest $request): RedirectResponse
    {
        $setup = $this->setupService->draft() ?? $this->setupService->current();
        $step = (int) $request->validated('step');
        $advance = ! $request->boolean('save_only');

        $this->setupService->saveStep($setup, $step, $request->validated(), $advance);

        if ($request->boolean('save_only')) {
            return redirect()
                ->route('settings.index')
                ->with('success', __('opening_setup.saved_continue_later'));
        }

        if ($step >= OpeningSetupService::TOTAL_STEPS) {
            return redirect()
                ->route('settings.opening-setup.review')
                ->with('success', __('opening_setup.step_saved'));
        }

        return redirect()
            ->route('settings.opening-setup.wizard', ['step' => $step + 1])
            ->with('success', __('opening_setup.step_saved'));
    }

    public function review(): View|RedirectResponse
    {
        $setup = $this->setupService->draft();

        if (! $setup) {
            $completed = $this->setupService->completed();

            return $completed
                ? redirect()->route('settings.opening-setup.show')
                : redirect()->route('settings.opening-setup.wizard');
        }

        return view('settings.opening-setup.review', [
            'setup' => $setup,
            'products' => Product::query()->pluck('name', 'id'),
            'warehouses' => Warehouse::query()->pluck('name', 'id'),
            'customers' => Customer::query()->pluck('name', 'id'),
            'suppliers' => Supplier::query()->pluck('name', 'id'),
            'units' => Unit::query()->pluck('abbreviation', 'id'),
        ]);
    }

    public function complete(Request $request): RedirectResponse
    {
        $setup = $this->setupService->draft();

        if (! $setup) {
            return redirect()->route('settings.opening-setup.index');
        }

        $this->setupService->complete($setup);

        return redirect()
            ->route('settings.opening-setup.show')
            ->with('success', __('opening_setup.completed'));
    }

    public function show(): View|RedirectResponse
    {
        $setup = $this->setupService->completed();

        if (! $setup) {
            return redirect()->route('settings.opening-setup.wizard');
        }

        return view('settings.opening-setup.show', [
            'setup' => $setup,
            'products' => Product::query()->pluck('name', 'id'),
            'warehouses' => Warehouse::query()->pluck('name', 'id'),
            'customers' => Customer::query()->pluck('name', 'id'),
            'suppliers' => Supplier::query()->pluck('name', 'id'),
            'units' => Unit::query()->pluck('abbreviation', 'id'),
        ]);
    }

    /**
     * @return list<array{number: int, key: string, optional: bool}>
     */
    protected function stepDefinitions(): array
    {
        return [
            ['number' => 1, 'key' => 'go_live_date', 'optional' => false],
            ['number' => 2, 'key' => 'opening_cash', 'optional' => false],
            ['number' => 3, 'key' => 'opening_bank', 'optional' => false],
            ['number' => 4, 'key' => 'opening_stock', 'optional' => false],
            ['number' => 5, 'key' => 'customer_balances', 'optional' => false],
            ['number' => 6, 'key' => 'supplier_balances', 'optional' => false],
            ['number' => 7, 'key' => 'opening_loans', 'optional' => true],
            ['number' => 8, 'key' => 'fixed_assets', 'optional' => true],
        ];
    }
}
