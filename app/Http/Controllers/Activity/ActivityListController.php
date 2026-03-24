<?php

namespace App\Http\Controllers\Activity;

use App\Http\Controllers\Controller;
use App\Services\Activity\ActivityListService;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;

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
            throw $e;
        }
    }
}
