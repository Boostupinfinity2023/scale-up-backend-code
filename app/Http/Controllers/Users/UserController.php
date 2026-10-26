<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\CreateUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Requests\Users\UpdateUserStatusRequest;
use App\Http\Requests\Users\Assigned_workRequest;
use App\Http\Requests\Users\visitsRequest;
use App\Http\Requests\Users\DocumentReuploadRequest;
use App\Services\Users\UserService;
use App\Services\Users\DocumentService;

use Illuminate\Http\Request;

class UserController extends Controller
{
    use \App\Traits\ApiResponse;
    protected $service;
    protected $documentService;

    public function __construct(UserService $service, DocumentService $documentService)
    {
        $this->service = $service;
        $this->documentService = $documentService;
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

    public function resetRegisteredDevice($id)
    {
        try {
            $user = $this->service->resetRegisteredDevice($id);
            return $this->successResponse(
                $user['data'] ?? [],
                $user['message'] ?? 'Registered device reset successfully.',
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateStatus(UpdateUserStatusRequest $req, $id)
    {
        try {
            $user = $this->service->updateStatus($id, $req->validated()['status']);
            return $this->successResponse(
                $user['data'] ?? [],
                $user['message'] ?? 'User status updated successfully.',
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }


    public function reupload(DocumentReuploadRequest $request)
    {
        try {

            $userId = $request->input('user_id');
            $documentType = $request->input('document_type');
            $file = $request->file('file');

            $result = $this->documentService->reuploadDocument(
                $userId,
                $documentType,
                $file,
                $request->ip()
            );

            return $this->successResponse(
                $result['data'] ?? [],
                $result['message'] ?? "Document uploaded successfully",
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

    public function shift_visit($user_id, Assigned_workRequest $request)
    {
        try {
            exit;
            $shift_visit = $this->service->visit_shift($user_id, $request->validated());
            return $this->successResponse(
                $user['data'] ?? $shift_visit,
                $user['message'] ?? "visit shift successfully",
                201
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    function visit_list()
    {
        try {
            $shift_visit = $this->service->visit_list();
            return $this->successResponse(
                $shift_visit['data'] ?? [],
                $shift_visit['message'] ?? "visit shift record successfully fetch",
                200,
                isset($shift_visit['meta']) ? $shift_visit['meta'] : [],
                isset($shift_visit['kpi']) ? $shift_visit['kpi'] : []
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function store_visit_activity($visit_id, visitsRequest $request)
    {
        try {
            $shift_visit = (new \App\Services\Users\Visit_Schedule())->update($visit_id, $request->validated());
            return $this->successResponse(
                $shift_visit['data'] ?? [],
                $shift_visit['message'] ?? "visit shift record successfully fetch",
                200,
                isset($shift_visit['meta']) ? $shift_visit['meta'] : []
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function user_information($user_id)
    {
        try {
            $user_info = $this->service->information($user_id);
            return $this->successResponse(
                $user_info['data'] ?? [],
                $user_info['message'] ?? "user data fetch.",
                200,
                $user_info['meta'] ?? [],

            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function visit_information($visit_id = null)
    {
        if (empty((int)$visit_id)) {
            throw new \Exception("visit id is missing or allow only numbers format");
        }

        $shift_visit = $this->service->visit_information($visit_id);
        return $this->successResponse(
            $shift_visit['data'] ?? [],
            $shift_visit['message'] ?? "visit shift record successfully fetch",
            200
        );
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
