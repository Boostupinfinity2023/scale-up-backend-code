<?php

namespace App\Http\Controllers\Workplan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workplan\StoreChangeRequestRequest;
use App\Http\Requests\Workplan\ResolveChangeRequestRequest;
use App\Services\Workplan\WorkplanChangeRequestService;

class WorkplanChangeRequestController extends Controller
{

    use \App\Traits\ApiResponse;

    public function __construct(
        private readonly WorkplanChangeRequestService $service
    ) {}

    public function store(StoreChangeRequestRequest $request, int $workPlanId)
    {
        try {
            $changeRequest = $this->service->store($request->validated(), $workPlanId);

            return $this->successResponse(
                $changeRequest['message'] ?? 'Change request submitted successfully.',
                $changeRequest['data'],
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function resolve(ResolveChangeRequestRequest $request, int $id)
    {
        try {
            $action = $request->validated('action');
            $changeRequest = $this->service->resolve($id, $action);

            $message = $action === 'approved'
                ? 'Request approved and workplan updated successfully.'
                : 'Request rejected.';

            return $this->successResponse($message, $changeRequest, 200);
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
