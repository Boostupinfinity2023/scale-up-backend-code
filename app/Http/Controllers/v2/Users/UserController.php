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
    
    function visit_list()
    {
        try
        {
            $shift_visit = $this->service->visit_list();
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
            'email' => 'required|email|unique:users,email,' . auth()->id(),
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
}