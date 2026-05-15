<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\LeaveRequest;
use App\Services\HRM\LeaveServices;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    use ApiResponse;

    public function __construct(private LeaveServices $leaveServices) {}

    public function list(Request $request)
    {
        try {
            $leave =  $this->leaveServices->list($request);
            return $this->successResponse(
                $leave['data'],
                'Leave list',
                200,
                $leave['meta']
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }
    public function Applist(Request $request)
    {
        try {
            $leave =  $this->leaveServices->listApp($request);
            return $this->successResponse(
                $leave['data'],
                'Leave list',
                200,
                $leave['meta']
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function create(LeaveRequest $request)
    {
        try {
            $data = $request->validated();

            $leave = $this->leaveServices->create($data);

            return $this->successResponse(
                $leave['data'],
                'Leave created successfully',
                200,
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function approve(Request $request)
    {
        try {
            $data = $request->validate([
                'id' => 'required|exists:usr_leaves,id',
                'status' => 'required|in:pending,approved,rejected',
            ]);

            $leave = $this->leaveServices->approve($data);

            return $this->successResponse(
                $leave,
                'Leave status updated successfully',
                200
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
