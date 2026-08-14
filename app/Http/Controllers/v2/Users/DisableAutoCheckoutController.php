<?php

namespace App\Http\Controllers\v2\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\StoreDisableAutoCheckoutRequest;
use App\Services\Users\DisableAutoCheckoutService;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\DB;

class DisableAutoCheckoutController extends Controller
{
    use ApiResponse;

    public function __construct(private DisableAutoCheckoutService $service) {}

    public function current()
    {
        try {
            $request = $this->service->currentForUser();

            return $this->successResponse(
                $request,
                $request ? 'Disable auto checkout request fetched.' : 'No disable auto checkout request for today.',
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function store(StoreDisableAutoCheckoutRequest $request)
    {
        try {
            DB::beginTransaction();
            $created = $this->service->create($request->validated());
            DB::commit();

            return $this->successResponse(
                $created,
                'Disable auto checkout request submitted.',
                201
            );
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
