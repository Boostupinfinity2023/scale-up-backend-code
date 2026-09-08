<?php

namespace App\Http\Controllers\Activity;

use App\Http\Controllers\Controller;
use App\Services\Activity\ActivityService;
use App\Http\Requests\Activity\StoreActivityRequest;
use App\Http\Requests\Activity\UpdatePaymentStatusRequest;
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
            throw $e;
        }
    }

    public function updatePaymentStatus(UpdatePaymentStatusRequest $request, $id)
    {
        try {
            $response = $this->activityService->updatePaymentStatus(
                $id,
                $request->validated()['payment_status']
            );

            if (($response['status'] ?? '') === 'error') {
                return $this->errorResponse(
                    $response['message'],
                    $response['code'] ?? 400
                );
            }

            return $this->successResponse(
                $response['data'],
                $response['message'],
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function delete($id)
    {
        try {
            $response = $this->activityService->delete($id);

            if (($response['status'] ?? '') === 'error') {
                return $this->errorResponse(
                    $response['message'],
                    $response['code'] ?? 400
                );
            }

            return $this->successResponse(
                $response['data'],
                $response['message'],
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
