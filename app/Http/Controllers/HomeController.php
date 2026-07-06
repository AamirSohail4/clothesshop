<?php

namespace App\Http\Controllers;

use App\Services\Erp\ErpContextService;
use App\Services\Home\HomeDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        protected ErpContextService $erpContext,
        protected HomeDashboardService $homeDashboard,
    ) {}

    public function index(Request $request): View
    {
        return view('home.index', [
            'modules' => $this->erpContext->launcherModules(),
            'dashboardCards' => $this->homeDashboard->cards(),
        ]);
    }
}
