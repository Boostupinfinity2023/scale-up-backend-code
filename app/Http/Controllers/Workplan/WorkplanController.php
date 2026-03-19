<?php

namespace App\Http\Controllers\Workplan;

use App\Http\controllers\Controller;
use App\Http\Requests\Workplan\CreateWorkplanRequest;
use Illuminate\Http\Request;

class WorkplanController extends Controller
{
    use \App\Traits\ApiResponse;

    protected $workplanService;

    public function __construct(\App\Services\Workplan\WorkplanService $workplanService)
    {
        $this->workplanService = $workplanService;
    }

    public function index(Request $request)
    {
        try {
            $result = $this->workplanService->index($request);
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200,
                $result['meta'] ?? []
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }


    public function create(CreateWorkplanRequest $request)
    {
        try {
            $validated = $request->validated();
            $result = [];

            foreach ($validated['date'] as $value) {
                $data = $validated;
                $data['date'] = $value;
                $result[] = $this->workplanService->create($data);
            }

            return $this->successResponse(
                $result,
                'Workplan created successfully',
                200
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }
}
