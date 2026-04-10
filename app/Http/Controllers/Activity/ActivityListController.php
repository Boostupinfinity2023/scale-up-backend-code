<?php

namespace App\Http\Controllers\Activity;

use App\Http\Controllers\Controller;
use App\Services\Activity\ActivityListService;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Log;

class ActivityListController extends Controller
{
    use ApiResponse;
    protected $activityListService;

    public function __construct(ActivityListService $activityListService)
    {
        $this->activityListService = $activityListService;
    }

    public function index(Request $request)
    {
        try {
            $result = $this->activityListService->getActivities($request);
            return $this->successResponse(
                $result['data'],
                $result['message'],
                200,
                $result['meta']
            );
        } catch (\Exception $e) {
            Log::error('Activity fetch failed', [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'requestdATA' => $request->all(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong while fetching activities',
        ], 500);
        }
    }
    public function indexApp(Request $request)
    {
        try {
            $result = $this->activityListService->getActivitiesApp($request);
            return $this->successResponse(
                $result['data'],
                $result['message'],
                200,
                $result['meta']
            );
        } catch (\Exception $e) {
            Log::error('Activity fetch failed', [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'requestdATA' => $request->all(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong while fetching activities',
        ], 500);
        }
    }
}
