<?php
namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\CreateUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Requests\Users\Assigned_workRequest;
use App\Services\Users\Visit_Schedule;

use App\Http\Requests\Users\LeadVisitRequest;
use App\Http\Requests\Users\UpdateVisitScheduleRequest;

class Lead extends Controller
{
    use \App\Traits\ApiResponse;
    protected $service;

    public function __construct(Visit_Schedule $service)
    {
        $this->service = $service;
    }
    
    public function update_shifting_schedule(UpdateVisitScheduleRequest $request, int $id)
    {
        try
        {
           $visit = $this->service->update($id,
               $request->only([
                    'purpose',
                    'location',
                    'followup_date_from',
                    'followup_date_to',
                    'time',
                    'priority',
                    'user_id',
                ])
            );
            
            return $this->successResponse(
                $visit['data'],
                $visit['message'] ?? "request successfully execute.",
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