<?php
namespace App\Http\Controllers\v2\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\CreateUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Requests\Users\Assigned_workRequest;
use App\Services\Users\Visit_Schedule;

use App\Http\Requests\Users\LeadVisitRequest;

class Lead extends Controller
{
    use \App\Traits\ApiResponse;
    protected $service;

    public function __construct(Visit_Schedule $service)
    {
        $this->service = $service;
    }
    
    public function update_shifting_schedule($visit_id  , LeadVisitRequest $request)
    {
        try
        {
            $data = $request->validated();
            $updateService = $this->service->update($visit_id , $data);
            return $this->successResponse(
                [],
                $updateService['message'] ?? "request successfully execute.",
                201
            );
        }catch(\Exception $e)
        {
            throw $e;
        }
    }
    
    
    public function create_visits(LeadVisitRequest $request)
    {
        try {
            $validated = $request->validated();
    
            /*
             |---------------------------------------
             | Normalize data
             |---------------------------------------
             | Agar single object aaya → array bana do
             */
            if (isset($validated[0]) === false) {
                $validated = [$validated];
            }
    
            $result = [];
    
            foreach ($validated as $visitData) {
                $result[] = $this->service->createVisit($visitData);
            }
    
            return $this->successResponse(
                $result,
                "Visit(s) created successfully.",
                201
            );
    
        } catch (\Exception $e) {
            throw $e;
        }
    }

    
    
}