<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use \App\Traits\ApiResponse;
    protected $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    public function adminDashboard(Request $request)
    {
        try {
            $data = $this->dashboardService->getAdminDashboard();

            return $this->successResponse($data, 200);
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
