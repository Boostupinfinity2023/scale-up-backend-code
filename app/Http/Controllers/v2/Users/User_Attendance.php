<?php
namespace App\Http\Controllers\v2\Users;

use App\Http\Controllers\Controller;
use App\Services\Users\AttendanceService;
use App\Http\Requests\Users\Attendance_Request;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class User_Attendance extends Controller
{
    use \App\Traits\ApiResponse;
    protected $service;

    public function __construct(AttendanceService $service)
    {
        $this->service = $service;
    }
    
    function index()
    {
        try
        {
            $Attendance_list = $this->service->AttendanceList();
            return $this->successResponse(
                $Attendance_list['data'] ?? [],
                $Attendance_list['message'] ?? "AttendanceList record successfully fetch",
                200,
                isset($Attendance_list['meta']) ? $Attendance_list['meta'] : [],
                isset($Attendance_list['kpi']) ? $Attendance_list['kpi'] : []
            );
        }catch (\Exception $e) {
           throw $e;
        }
    }
    function AppAttendanceindex()
    {
        try
        {
            $Attendance_list = $this->service->AppAttendanceList();
            return $this->successResponse(
                $Attendance_list['data'] ?? [],
                $Attendance_list['message'] ?? "AttendanceList record successfully fetch",
                200,
                isset($Attendance_list['meta']) ? $Attendance_list['meta'] : [],
                isset($Attendance_list['kpi']) ? $Attendance_list['kpi'] : []
            );
        }catch (\Exception $e) {
           throw $e;
        }
    }

    public function attendance_mark(Attendance_Request $req)
    {
        try {
            DB::beginTransaction(); 
            $attendance_services = $this->service->markAttendance($req->validated());
            DB::commit();
            return $this->successResponse(
                $attendance_services['data'] ?? [],
                $attendance_services['message'] ?? "Clock In action executed.",
                201
            );
        } catch (\Exception $e) {
            DB::rollBack(); 
            throw $e;
        }
    }
    
    public function working_hours(Request $req)
    {
        try {
            DB::beginTransaction(); 
            $attendance_services = $this->service->calculateTotalWorkingHours($req);
            DB::commit();
            return $this->successResponse(
                $attendance_services['data'] ?? [],
                $attendance_services['message'] ?? "Clock In Working Hours.",
                200
            );
        } catch (\Exception $e) {
            DB::rollBack(); 
            throw $e;
        }
    }
    
    function attendance_status()
    {
        try {
            DB::beginTransaction(); 
            $attendance_services = $this->service->attendance_status();
            DB::commit();
            return $this->successResponse(
                $attendance_services['data'] ?? [],
                $attendance_services['message'] ?? "Clock In Working status.",
                200
            );
        } catch (\Exception $e) {
            DB::rollBack(); 
            throw $e;
        }
    }
}