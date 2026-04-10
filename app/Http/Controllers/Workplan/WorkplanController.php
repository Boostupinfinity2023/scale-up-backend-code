<?php

namespace App\Http\Controllers\Workplan;

use App\Http\Controllers\Controller;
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

    // public function index(Request $request)
    // {
    //     try {
    //         $result = $this->workplanService->index($request);
    //         return $this->successResponse(
    //             $result['data'] ?? [],
    //             $result['message'] ?? 'No data found',
    //             200,
    //             $result['meta'] ?? []
    //         );
    //     } catch (\Exception $e) {
    //         throw $e;
    //     }
    // }


    public function groupedSummary(Request $request)
    {
        try {
            $result = $this->workplanService->groupedSummary($request);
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

    public function agentPlans(Request $request, int $userId)
    {
        try {
            $result = $this->workplanService->agentPlans($request, $userId);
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

            foreach ($validated['workplans'] as $entry) {
                foreach ($entry['date'] as $date) {
                    $data = [
                        'user_id' => $entry['user_id'],
                        'state' => $entry['state'],
                        'city' => $entry['city'],
                        'date' => $date,
                    ];
                    $result[] = $this->workplanService->create($data);
                }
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


    public function getUserWorkPlans(Request $request)
    {
        try {
            $plans = $this->workplanService->getAppUserWorkPlans($request);

            return $this->successResponse(
                $plans['data'],
                'Work plans fetched successfully',
                200,
                $plans['meta']
            );
        } catch (\Throwable $th) {
            throw $th;
        }

    }
    public function getAppUserWorkPlans(int $userId, Request $request)
    {
        $perPage = $request->input('limit', 10);

        if (!$userId) {
            return response()->json([
                'status' => false,
                'message' => 'user_id is required'
            ], 400);
        }

        $plans = $this->workplanService->getUserWorkPlans($userId, $perPage);

        return $this->successResponse(
            $plans->items(),
            'Work plans fetched successfully',
            200,
            [
                'current_page' => $plans->currentPage(),
                'last_page' => $plans->lastPage(),
                'per_page' => $plans->perPage(),
                'total' => $plans->total(),
            ]
        );
    }
}
