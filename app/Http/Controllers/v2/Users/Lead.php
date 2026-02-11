<?php
namespace App\Http\Controllers\v2\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\CreateUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Requests\Users\Assigned_workRequest;
use App\Services\Users\Visit_Schedule;

use App\Http\Requests\Users\LeadVisitRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
                $result[] = $this->service->createAgentVisit($visitData);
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

      public function contact_type($type, Request $request)
    {
          try {
            $data = DB::table('companies')->select('id', 'owner_name')->where('company_type', $type)->get();
            $result = [];   

            $result['data'] =$data ?? [];
            $result['message'] =  'Stats fetch successfully';

          
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200
            );
        } catch (\Exception $e) {
             throw $e;
        }
    }
    
       public function visitstatus(Request $request)
    {
    
          try {
            $data = DB::table('visit_schedules_status')->select('id', 'status_name')->get();
            $result = [];   

            $result['data'] =$data ?? [];
            $result['message'] =  'Stats fetch successfully';

          
            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'No data found',
                200
            );
        } catch (\Exception $e) {
             throw $e;
        }
    }
    
        public function lead_stats(Request $request)
        {

            try {
                $userId = auth()->id();
                // Pending leads: status 'new'
                $pendingLeads = DB::table('leads')
                    ->where('agent_id', $userId)
                    ->where('lead_status', 'new')
                    ->count();

                // Complete leads: status 'won'
                $completeLeads = DB::table('leads')
                    ->where('agent_id', $userId)
                    ->where('lead_status', 'won')
                    ->count();

                // Total leads: both
                $totalLeads = DB::table('leads')
                    ->where('agent_id', $userId)
                    ->whereIn('lead_status', ['new', 'won'])
                    ->count();

                $result = [
                    'pending_leads' => $pendingLeads,
                    'complete_leads' => $completeLeads,
                    'total_leads' => $totalLeads,
                ];
                $message = 'Stats fetch successfully';

                return $this->successResponse(
                    $result,
                    $message,
                    200
                );
            } catch (\Exception $e) {
                throw $e;
            }
        }
    
    
}