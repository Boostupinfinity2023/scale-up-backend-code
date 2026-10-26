<?php
namespace App\Http\Controllers\v2\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\CreateUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Requests\Users\Assigned_workRequest;
use App\Http\Requests\Users\visitsRequest;
use App\Services\Users\UserService;
use Illuminate\Contracts\Validation\Validator;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    use \App\Traits\ApiResponse;
    protected $service;

    public function __construct(UserService $service)
    {
        $this->service = $service;
    }

    public function index(Request $req)
    {
        try {
            $users = $this->service->list();
            return $this->successResponse(
                $users['data'] ?? [],
                $users['message'] ?? 'No data found',
                200,
                $users['meta'] ?? [],
                $users['kpi'] ?? []
            );

        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function show($id)
    {
        try {
            $user = $this->service->find($id);
            return response()->json($user, 200);
        } catch (\Exception $e) {
           throw $e;
        }
    }

    public function create(CreateUserRequest $req)
    {
        try {
            $user = $this->service->create($req->validated());
            return $this->successResponse(
                $user['data'] ?? [],
                $user['message'] ?? "request successfully execute.",
                201
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function update(UpdateUserRequest $req, $id)
    {
        try {
            $user = $this->service->update($id, $req->validated());
            return $this->successResponse(
                $user['data'] ?? [],
                $user['message'] ?? "User updated successfully",
                201
            );
        } catch (\Exception $e) {
           throw $e;
        }
    }

    public function delete($id)
    {
        try {
            $this->service->delete($id);
            return response()->json(['message' => 'User deleted successfully'], 200);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function uploadDocument(Request $req, $id)
    {
        $req->validate([
            'document' => 'required|file|max:10240', 
            'document_type' => 'required|string'
        ]);

        try {
            $document = $this->service->uploadDocument($id, $req->file('document'), $req->document_type);
            return response()->json([
                'message' => 'Document uploaded successfully',
                'data' => $document
            ], 201);
        } catch (\Exception $e) {
           throw $e;
        }
    }
    
    public function shift_visit($user_id , Assigned_workRequest $request)
    {
        try
        {
            exit;
            $shift_visit = $this->service->visit_shift($user_id, $request->validated());
            return $this->successResponse(
                $user['data'] ?? $shift_visit,
                $user['message'] ?? "visit shift successfully",
                201
            );
        }catch (\Exception $e) {
           throw $e;
        }
    }
    
    public function visits()
    {
        try
        {
            $shift_visit = $this->service->app_visit_list();
            // $shift_visit = $this->service->visits();
            return $this->successResponse(
                $shift_visit['data'] ?? [],
                $shift_visit['message'] ?? "visit shift record successfully fetch",
                200,
                isset($shift_visit['meta']) ? $shift_visit['meta'] : [],
                isset($shift_visit['kpi']) ? $shift_visit['kpi'] : []
            );

        }catch (\Exception $e) {
           throw $e;
        }
    }
    
    public function store_visit_activity($visit_id  , visitsRequest $request)
    {
       try
        {
            $shift_visit = (new \App\Services\Users\Visit_Schedule())->update($visit_id , $request->validated());
            return $this->successResponse(
                $shift_visit['data'] ?? [],
                $shift_visit['message'] ?? "visit shift record successfully fetch",
                200,
                isset($shift_visit['meta']) ? $shift_visit['meta'] : []
            );

        }catch (\Exception $e) {
           throw $e;
        }
    }
    
    public function user_information($user_id)
    {
        try
        {
            $user_info = $this->service->information($user_id);
            return $this->successResponse(
                $user_info['data'] ?? [],
                $user_info['message'] ?? "user data fetch.",
                200
            );

        }catch (\Exception $e) {
           throw $e;
        }
    }
    
    public function visit_information($visit_id = null)
    {
        if(empty((int)$visit_id))
        {
            throw new \Exception("visit id is missing or allow only numbers format");
        }
        
        $shift_visit = $this->service->visit_information($visit_id);
        return $this->successResponse(
            $shift_visit['data'] ?? [],
            $shift_visit['message'] ?? "visit shift record successfully fetch",
            200
        );
        
    }

    public function profile()
    {
        try {
            $user = auth()->user();
            
         
            $profile = $this->service->getProfileWithImage($user->id);
          
            return $this->successResponse(
                $profile['data'] ?? [],
                $profile['message'] ?? 'Profile details fetched successfully.',
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateProfileImage(Request $request)
    {
        $request->validate([
            'profile_image' => 'required|image|max:2048',
        ]);

        try {
            $user = auth()->user();
            $result = $this->service->updateProfileImage($user->id, $request->file('profile_image'));

            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'Profile image updated successfully.',
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateProfile(Request $request)
    {
        $request->validate([
            'user_name' => 'required|string|max:255',
            'email' => 'required|email',
            'contact_number' => 'nullable|string|max:15',
            'address' => 'nullable|string|max:500',


            'adhar_card_number' => 'nullable|numeric|digits:12',
            'pan_card_number' => 'nullable|string|size:10|regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/',
            'account_number' => 'nullable|numeric|digits_between:8,20',
            'driving_license_number' => 'nullable|string|max:20',

        ]);

        try {
            $user = auth()->user();
            $result = $this->service->updateProfile($user->id, $request->only(['user_name', 'email', 'contact_number', 'address', 'adhar_card_number', 'pan_card_number', 'driving_license_number', 'account_number']));

            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? 'Profile updated successfully.',
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

      public function conpany_list($type, Request $req)
    {
        try {
            $users = $this->service->conpany_list($type);
            return $this->successResponse(
                $users['data'] ?? [],
                $users['message'] ?? 'No data found',
                200,
                $users['meta'] ?? [],
                $users['kpi'] ?? []
            );

        } catch (\Exception $e) {
            throw $e;
        }
    }

        public function visit_stats(Request $request)
        {

            try {
                $userId = auth()->id();
                // Define status IDs for pending and completed (update as per your DB values)
                //1 = Open
                //2 = Pending
                //3 = In Progress
                //4 = Scheduled
                //5 = Completed
                //6 = Rescheduled
                //7 = Cancelled
                //8 = Not Interested
                $openStatusId = 1; // Example: 1 = Pending
                $pendingStatusId = 2; // Example: 1 = Pending
                $completedStatusId = 5; // Example: 2 = Completed

                // Pending visits
                $openVisits = DB::table('visit_schedules')
                    ->where('user_id', $userId)
                    ->where('status', $openStatusId)
                    ->count();
                // Pending visits
                $pendingVisits = DB::table('visit_schedules')
                    ->where('user_id', $userId)
                    ->where('status', $pendingStatusId)
                    ->count();

                // Completed visits
                $completedVisits = DB::table('visit_schedules')
                    ->where('user_id', $userId)
                    ->where('status', $completedStatusId)
                    ->count();

                // Total visits (pending + completed)
                $totalVisits = DB::table('visit_schedules')
                    ->where('user_id', $userId)
                    ->whereIn('status', [$pendingStatusId, $completedStatusId])
                    ->count();

                $result = [
                    'open_visits' => $openVisits,
                    'pending_visits' => $pendingVisits,
                    'completed_visits' => $completedVisits,
                    'total_visits' => $totalVisits,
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
         /**
     * Attendance stats for logged-in user by month/year
     * @param Request $request (expects 'month' and 'year' params)
     * @return JSON response with present/absent stats
     */
    public function attendance_stats(Request $request)
    {
        $userId = auth()->id();
        $month = $request->input('month');
        $year = $request->input('year');
      
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
        $presentDays = [];
        $absentDays = [];
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
            $weekday = date('w', strtotime($date));
            if ($weekday == 0) continue; // skip Sunday
            $attendance = \DB::table('attendance_sheet')
                ->where('usr_id', $userId)
                ->whereDate('clockIn', $date)
                ->first();
            if ($attendance) {
                $presentDays[] = $date;
            } else {
                $absentDays[] = $date;
            }
        }
        $result = [
            'present_count' => count($presentDays),
            'absent_count' => count($absentDays),
        ];
        return $this->successResponse($result, 'Attendance stats fetched successfully', 200);
    }

    public function zoneOptions()
    {
        return $this->successResponse(
            \App\Enums\UserZone::all(),
            'Zone options retrieved successfully.',
            200
        );
    }
}