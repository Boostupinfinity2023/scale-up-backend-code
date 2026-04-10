<?php

namespace App\Http\Controllers\Activity;

use App\Http\Controllers\Controller;
use App\Services\Activity\ActivityService;
use App\Http\Requests\Activity\StoreActivityRequest;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;

class ActivityController extends Controller
{
    use ApiResponse;
    protected $activityService;

    public function __construct(ActivityService $activityService)
    {
        $this->activityService = $activityService;
    }

    public function store(StoreActivityRequest $request)
    {
        try {
            $response = $this->activityService->create($request);
            return $this->successResponse(
                $response['data'],
                $response['message'],
                200
            );
        } catch (\Exception $e) {
            return $this->successResponse(
                $response['data'],
                $response['message'],
                200
            );
        }
    }
}
