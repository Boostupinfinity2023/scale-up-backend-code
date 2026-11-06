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
            $filters = [
                'zone'    => $request->input('zone'),
                'state'   => $request->input('state'),
                'user_id' => $request->input('user_id'),
                'start'   => $request->input('start'),
                'end'     => $request->input('end'),
            ];

            $data = $this->dashboardService->getAdminDashboard($filters);

            return $this->successResponse($data, 200);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function filterOptions()
    {
        try {
            $data = $this->dashboardService->getFilterOptions();
            return $this->successResponse($data, 200);
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
