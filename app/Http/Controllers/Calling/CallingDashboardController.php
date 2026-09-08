<?php

namespace App\Http\Controllers\Calling;

use App\Http\Controllers\Controller;
use App\Services\Calling\CallingDashboardService;
use Illuminate\Http\Request;

class CallingDashboardController extends Controller
{
    use \App\Traits\ApiResponse;

    protected $service;

    public function __construct(CallingDashboardService $service)
    {
        $this->service = $service;
    }

    public function dashboard(Request $request)
    {
        try {
            $userId = $request->filled('user_id') ? (int) $request->input('user_id') : null;
            $data = $this->service->getDashboard($userId);

            return $this->successResponse($data, 'Calling dashboard fetched successfully.', 200);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function upcoming(Request $request)
    {
        try {
            $userId = $request->filled('user_id') ? (int) $request->input('user_id') : null;
            $page = (int) $request->input('page', 1);
            $limit = (int) $request->input('limit', 10);
            $result = $this->service->getUpcomingCallsPaginated($userId, $page, $limit);

            return $this->successResponse(
                $result['data'] ?? [],
                'Upcoming calls fetched successfully.',
                200,
                $result['meta'] ?? []
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function telecallers()
    {
        try {
            $data = $this->service->getTelecallers();

            return $this->successResponse($data, 'Telecallers fetched successfully.', 200);
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
