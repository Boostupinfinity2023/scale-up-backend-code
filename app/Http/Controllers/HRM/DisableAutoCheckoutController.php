<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\UpdateDisableAutoCheckoutStatusRequest;
use App\Services\Users\DisableAutoCheckoutService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DisableAutoCheckoutController extends Controller
{
    use ApiResponse;

    public function __construct(private DisableAutoCheckoutService $service) {}

    public function list(Request $request)
    {
        try {
            $result = $this->service->list($request);

            return $this->successResponse(
                $result['data'],
                'Disable auto checkout requests fetched.',
                200,
                $result['meta']
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function show(int $id)
    {
        try {
            $request = $this->service->show($id);

            return $this->successResponse(
                $request,
                'Disable auto checkout request details.',
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateStatus(UpdateDisableAutoCheckoutStatusRequest $request)
    {
        try {
            DB::beginTransaction();
            $updated = $this->service->updateStatus($request->validated());
            DB::commit();

            return $this->successResponse(
                $updated,
                'Disable auto checkout request status updated.',
                200
            );
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
