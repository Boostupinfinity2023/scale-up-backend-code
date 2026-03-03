<?php
namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\CreateUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Requests\Users\Assigned_workRequest;
use App\Services\Users\Visit_Schedule;

use App\Http\Requests\Users\LeadVisitRequest;
use App\Http\Requests\Users\UpdateVisitScheduleRequest;

use App\Http\Requests\Users\VisitCommentRequest;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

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


    
    public function create_comment(VisitCommentRequest $request,$visit_id){
         try {
             
             $result=$this->service->createComment($request->validated(),$visit_id);
             
              return $this->successResponse(
                $result,
                "Comment added successfully.",
                201
            );
         }catch (\Exception $e) {
            throw $e;
        }
    }
    
    
    public function Visit_comments(Request $request, $visit_id)
    {
        $perPage = $request->input('per_page', 20);
        $page    = $request->input('page', 1);
    
        $offset = ($page - 1) * $perPage;
    
        // Total count
        $total = DB::table('visit_comment')
            ->where('visit_id', $visit_id)
            ->count();
    
        // Fetch paginated data
        $data = DB::table('visit_comment as vc')
            ->join('users as u', 'vc.commented_by', '=', 'u.id')
            ->where('vc.visit_id', $visit_id)
            ->select(
                'vc.id',
                'vc.comment',
                'vc.created_at',
                'u.id as user_id',
                'u.user_name',
                'u.email'
            )
            ->orderBy('vc.created_at', 'desc')
            ->offset($offset)
            ->limit($perPage)
            ->get();
    
        // Check if more records exist
        $hasMore = ($offset + $perPage) < $total;
        
          return $this->successResponse(
                $data,
                "Comment fetch successfully.",
                200,
                [
                'total_record' => $total,
                'has_more'     => $hasMore
            ]
            );
    }

    
}