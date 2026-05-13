<?php

namespace App\Services\Users;

use Illuminate\Support\Facades\DB;
use App\Models\Users\Attendance;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;
use App\Traits\UserHierarchy;
use Exception;

class AttendanceService
{
    protected $module;
    public function __construct()
    {
        $this->module = new Attendance();
    }

    protected function validation_request($user_id = null, $action_id = null)
    {
        $hasActiveEntry = $this->module::where('usr_id', $user_id)
            ->whereNull("clockOut")
            ->exists();
        if ($hasActiveEntry && empty($action_id)) {
            throw new \Exception("You already have an active attendance. Please clock-out first.");
        }

        if (!empty($action_id)) {
            $record = $this->module::where('usr_id', $user_id)
                ->where("id", $action_id)
                ->first();
            if (!$record) {
                throw new \Exception("Invalid request. No matching attendance record found.");
            }
            if (!is_null($record->clockOut)) {
                throw new \Exception("This attendance session is already completed.");
            }
        }
    }

    protected function location_infomation()
    {
        $data = request()->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $lat = $data['latitude'];
        $lon = $data['longitude'];

        $url = "https://api.bigdatacloud.net/data/reverse-geocode-client?latitude={$lat}&longitude={$lon}&localityLanguage=en";
        $response = Http::timeout(3)->get($url);

        if (!$response->successful()) {
            return [
                'success' => false,
                'address' => null,
                'message' => 'Location lookup failed',
            ];
        }

        $data = $response->json();
        return [
            'success' => true,
            'lat' => $lat,
            'lon' => $lon,
            'address' => $data['locality'] . ', ' . $data['principalSubdivision'] . ', ' . $data['countryName'],
            'details' => $data,
        ];
    }


    protected function complete_Attendance($action_id = null, $userId = null)
    {
        $data = request()->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $attendance = $this->module::where('id', $action_id)
            ->where('usr_id', $userId)
            ->first();

        if (!$attendance) {
            throw new \Exception("Attendance record not found.");
        }

        if ($attendance->clockOut !== null) {
            throw new \Exception("You have already clocked out.");
        }


        $locationInformation = $this->location_infomation();
        $updated = $attendance->update([
            'clockOut' => now(),
            'clockOut_latitude' => $data['latitude'],
            'clockOut_longitude' => $data['longitude'],
            'clockOut_address' => $locationInformation['address']
        ]);

        if (!$updated) {
            throw new \Exception("Failed to mark clock out. Try again.");
        }

        return [
            'status' => 'success',
            'message' => 'Clock out successful'
        ];
    }

    protected function startClockin($user_id)
    {
        $data = request()->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'work_mode' => 'required|string|in:home,away,office',
        ]);

        $active = $this->module::where('usr_id', $user_id)
            ->whereNull('clockOut')
            ->first();

        if ($active) {
            throw new \Exception("You are already clocked in.");
        }

        $locationInformation = $this->location_infomation();

        $attendance = $this->module::create([
            'usr_id' => $user_id,
            'clockIn' => now(),
            'work_mode' => $data['work_mode'],
            'clockIn_latitude' => $data['latitude'],
            'clockIn_longitude' => $data['longitude'],
            'clockIn_address' => $locationInformation['address'] ?? null,
        ]);

        return [
            'status' => 'success',
            'message' => 'Clock in successful',
            'data' => [
                'id' => $attendance->id,
                'clockIn' => $attendance->clockIn,
                'work_mode' => $attendance->work_mode,
                'latitude' => $attendance->clockIn_latitude,
                'longitude' => $attendance->clockIn_longitude,
            ],
        ];
    }


    public function AttendanceList()
    {
        try {

            $view = request()->get("view");
            $class = new \App\Repositories\KPI\kpi();

            $filters = request()->post("filter");
            $cleanFilters = array_filter(
                [
                    "users.id" => $filters["user_id"] ?? null,
                    "attendance_sheet.work_mode" => $filters["work_mode"] ?? null,
                    "users.user_name" => !empty($filters["name"])
                        ? ["like" => $filters["name"]]
                        : null,
                    "users.email" => !empty($filters["email"])
                        ? ["like" => $filters["email"]]
                        : null,
                    "attendance_sheet.clockIn" =>
                    !empty($filters["dateRange"]["from"]) &&
                        !empty($filters["dateRange"]["to"])
                        ? [
                            "between" => [
                                $filters["dateRange"]["from"] . " 00:00:00",
                                $filters["dateRange"]["to"] . " 23:59:59",
                            ],
                        ]
                        : null,
                ],
                function ($value) {
                    if ($value === null || $value === "") {
                        return false;
                    }
                    if (
                        is_array($value) &&
                        isset($value["like"]) &&
                        empty($value["like"])
                    ) {
                        return false;
                    }
                    return true;
                }
            );
            if ($view === 'onlykpi') {
                return [
                    'status' => 'success',
                    'message' => 'attendance record kpi fetch successfully.',
                    'data' => [],
                    'meta' => [],
                    'kpi' => $class->Attendance()
                ];
            }
            $lead_table = (new \App\Services\Global_Service\table())->getTableData([
                'table' => 'attendance_sheet',
                'select' => ["attendance_sheet.*", "users.user_name", "users.email"],
                'joins' => [
                    [
                        'type' => 'left',
                        'table' => 'users',
                        'on' => ['attendance_sheet.usr_id', '=', 'users.id']
                    ]
                ],
                "filters" => $cleanFilters,
                'custom_query' => function ($query) {
                    return UserHierarchy::applyUserScope(
                        $query,
                        'users'
                    );
                }

            ]);
            return [
                'status' => 'success',
                'message' => 'attendance record fetch successfully.',
                'data' => $lead_table['data'] ?? [],
                'meta' => $lead_table['meta'] ?? [],
                'kpi' => $class->Attendance()
            ];
        } catch (Exception $e) {
            throw $e;
        }
    }
    public function AppAttendanceList()
    {
        try {

            $view = request()->get("view");
            $class = new \App\Repositories\KPI\kpi();

            $filters = request()->post("filter");
            $cleanFilters = array_filter(
                [
                    "attendance_sheet.usr_id" => auth()->id(),
                    "users.id" => $filters["user_id"] ?? null,
                    "attendance_sheet.work_mode" => $filters["work_mode"] ?? null,
                    "users.user_name" => !empty($filters["name"])
                        ? ["like" => $filters["name"]]
                        : null,
                    "users.email" => !empty($filters["email"])
                        ? ["like" => $filters["email"]]
                        : null,
                    "attendance_sheet.clockIn" =>
                    !empty($filters["dateRange"]["from"]) &&
                        !empty($filters["dateRange"]["to"])
                        ? [
                            "between" => [
                                $filters["dateRange"]["from"],
                                $filters["dateRange"]["to"],
                            ],
                        ]
                        : null,
                ],
                function ($value) {
                    if ($value === null || $value === "") {
                        return false;
                    }
                    if (
                        is_array($value) &&
                        isset($value["like"]) &&
                        empty($value["like"])
                    ) {
                        return false;
                    }
                    return true;
                }
            );
            if ($view === 'onlykpi') {
                return [
                    'status' => 'success',
                    'message' => 'attendance record kpi fetch successfully.',
                    'data' => [],
                    'meta' => [],
                    'kpi' => $class->Attendance()
                ];
            }
            $lead_table = (new \App\Services\Global_Service\table())->getTableData([
                'table' => 'attendance_sheet',
                'select' => ["attendance_sheet.*", "users.user_name", "users.email"],
                'joins' => [
                    [
                        'type' => 'left',
                        'table' => 'users',
                        'on' => ['attendance_sheet.usr_id', '=', 'users.id']
                    ]
                ],
                "filters" => $cleanFilters,
            ]);
            return [
                'status' => 'success',
                'message' => 'attendance record fetch successfully.',
                'data' => $lead_table['data'] ?? [],
                'meta' => $lead_table['meta'] ?? [],
                'kpi' => $class->Attendance()
            ];
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function markAttendance($data = [])
    {
        try {
            /***
             *
             * Check already not clock in validation start
             * 
             ***/
            $user_id = auth()->user()->id;
            $this->validation_request($user_id, isset($data['action_id']) ? $data['action_id'] : null);
            /***
             *
             * Check already not clock in validation end
             * 
             ***/
            if (isset($data['action_id']) && !empty(isset($data['action_id']))) {
                $response = $this->complete_Attendance($data['action_id'], $user_id);

                return [
                    'status' => 'success',
                    'message' => $response['message'] ?? 'Clock out successful',
                    "data" => $response['data'] ?? []
                ];
            }

            $response = $this->startClockin($user_id);
            return [
                'status' => 'success',
                'message' => $response['message'] ?? 'Action execute successful',
                "data" => $response['data'] ?? []
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function calculateTotalWorkingHours($request = null)
    {
        $validator = Validator::make($request->all(), [
            'filter.auth_id' => 'nullable|integer|exists:users,id',
            'filter.daterangeFrom' => 'required|date|before_or_equal:filter.daterangeTo',
            'filter.daterangeTo' => 'required|date|after_or_equal:filter.daterangeFrom',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'code' => 422,
                'errors' => $validator->errors()
            ], 422)->send();
            exit;
        }

        $auth_id = $request->input('filter.auth_id');
        $fromDate = $request->input('filter.daterangeFrom');
        $toDate = $request->input('filter.daterangeTo');

        $query = $this->module::query();
        if ($auth_id) {
            $query->where('usr_id', $auth_id);
        }

        if ($fromDate && $toDate) {
            $query->whereBetween('created_at', ["$fromDate 00:00:00", "$toDate 23:59:59"]);
        }

        $totalHours = $query->select(
            DB::raw("ROUND(SUM(TIMESTAMPDIFF(MINUTE, clockIn, clockOut)) / 60, 2) as total_hours")
        )->first()->total_hours ?? 0;

        return ['data' => ['calculateTotalWorkingHours' => $totalHours], 'message' => 'fetch working Hours'];
    }
    function attendance_status()
    {
        $auth_id = auth()->user()->id;
        $query = $this->module::query();
        if ($auth_id) {
            $query->where('usr_id', $auth_id)->whereNull('clockOut');
        } else {
            throw new \Exception("Error: Auth id is missing.");
        }
        $data = $query->first();
        if ($data) {
            return ['data' => $data, 'success' => true];
        } else {
            return ['success' => false, 'message' => "clock out not start"];
        }
    }
}
