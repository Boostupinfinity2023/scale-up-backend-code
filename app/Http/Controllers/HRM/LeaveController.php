<?php

namespace App\Http\Controllers\HRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\LeaveRequest;
use App\Models\HRM\Leave;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    use ApiResponse;
    public function index() {}

    public function create(LeaveRequest $request)
    {
        try {

            $data = $request->validated();

            $leave = Leave::create($data);

            return $this->successResponse("Leave created successfully", $leave);
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
