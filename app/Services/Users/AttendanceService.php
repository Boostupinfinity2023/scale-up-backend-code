<?php

namespace App\Services\Users;

use Illuminate\Support\Facades\DB;
use App\Enums\DisableAutoCheckoutStatus;
use App\Models\Users\Attendance;
use App\Models\Users\DisableAutoCheckoutRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;
use App\Traits\UserHierarchy;
use Carbon\Carbon;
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
            'clock_out' => 'nullable|date',
            'clockOut_address' => 'nullable|string|max:1000',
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

        $clockOutAddress = !empty($data['clockOut_address'])
            ? trim($data['clockOut_address'])
            : ($this->location_infomation()['address'] ?? null);
        // $locationInformation = $this->location_infomation();
        $updated = $attendance->update([
            // 'clockOut' => now(),
            'clockOut' => !empty($data['clock_out'])
                ? \Carbon\Carbon::parse($data['clock_out'])
                : now(),
            'clockOut_latitude' => $data['latitude'],
            'clockOut_longitude' => $data['longitude'],
            // 'clockOut_address' => $locationInformation['address']
            'clockOut_address' => $clockOutAddress,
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
            'work_mode' => 'required|string|in:home,away,office,manual',
            'clockIn_address' => 'required_if:work_mode,manual|nullable|string|max:1000',
        ]);

        $active = $this->module::where('usr_id', $user_id)
            ->whereNull('clockOut')
            ->first();

        if ($active) {
            throw new \Exception("You are already clocked in.");
        }

        // $locationInformation = $this->location_infomation();
        $clockInAddress = $data['work_mode'] === 'manual'
            ? trim($data['clockIn_address'] ?? '')
            : ($this->location_infomation()['address'] ?? null);

        $attendance = $this->module::create([
            'usr_id' => $user_id,
            'clockIn' => now(),
            'work_mode' => $data['work_mode'],
            'clockIn_latitude' => $data['latitude'],
            'clockIn_longitude' => $data['longitude'],
            // 'clockIn_address' => $locationInformation['address'] ?? null,
            'clockIn_address' => $clockInAddress,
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

            $limit = (int) (request()->get("limit", 10));
            $activePage = (int) (request()->get("page", 1));
            $offset = ($activePage - 1) * $limit;

            $dateFrom = $filters["dateRange"]["from"] ?? now()->toDateString();
            $dateTo = $filters["dateRange"]["to"] ?? now()->toDateString();

            if ($view === 'onlykpi') {
                return [
                    'status' => 'success',
                    'message' => 'Attendance KPI fetched successfully.',
                    'data' => [],
                    'meta' => [],
                    'kpi' => $class->Attendance()
                ];
            }

            $presentRows = DB::table('attendance_sheet')
                ->leftJoin('users', 'attendance_sheet.usr_id', '=', 'users.id')
                ->select('attendance_sheet.*', 'users.user_name', 'users.email')
                ->whereBetween('attendance_sheet.clockIn', [
                    $dateFrom . ' 00:00:00',
                    $dateTo . ' 23:59:59',
                ])
                ->when(!empty($filters["user_id"]), fn($q) => $q->where('users.id', $filters["user_id"]))
                ->when(!empty($filters["work_mode"]), fn($q) => $q->where('attendance_sheet.work_mode', $filters["work_mode"]))
                ->when(!empty($filters["name"]), fn($q) => $q->where('users.user_name', 'like', '%' . $filters["name"] . '%'))
                ->when(!empty($filters["email"]), fn($q) => $q->where('users.email', 'like', '%' . $filters["email"] . '%'))
                ->when(!empty($filters["state"]), fn($q) => $q->where('users.state', 'like', '%' . $filters["state"] . '%'))
                ->when(true, fn($q) => UserHierarchy::applyUserScope($q, 'users'))
                ->get()
                ->map(fn($row) => (array) $row + ['attendance_status' => 'present'])
                ->toArray();


            $presentLookup = [];
            foreach ($presentRows as $row) {
                $date = \Carbon\Carbon::parse($row['clockIn'])->toDateString();
                $presentLookup[$row['usr_id'] . '_' . $date] = true;
            }

            $absentRows = [];
            if (empty($filters["work_mode"])) {

                $users = \App\Models\User::where('status', 'active')
                    ->when(!empty($filters["user_id"]), fn($q) => $q->where('id', $filters["user_id"]))
                    ->when(!empty($filters["name"]), fn($q) => $q->where('user_name', 'like', '%' . $filters["name"] . '%'))
                    ->when(!empty($filters["email"]), fn($q) => $q->where('email', 'like', '%' . $filters["email"] . '%'))
                    ->when(!empty($filters["state"]), fn($q) => $q->where('users.state', 'like', '%' . $filters["state"] . '%'))
                    ->get(['id', 'user_name', 'email']);

                $cursor = \Carbon\Carbon::parse($dateFrom);
                $end = \Carbon\Carbon::parse($dateTo);

                while ($cursor->lte($end)) {
                    $date = $cursor->toDateString();
                    foreach ($users as $user) {
                        if (!isset($presentLookup[$user->id . '_' . $date])) {
                            $absentRows[] = [
                                'id' => null,
                                'usr_id' => $user->id,
                                'work_mode' => null,
                                'clockIn' => null,
                                'clockIn_latitude' => null,
                                'clockIn_longitude' => null,
                                'clockIn_address' => null,
                                'clockOut' => null,
                                'clockOut_latitude' => null,
                                'clockOut_longitude' => null,
                                'clockOut_address' => null,
                                'created_at' => null,
                                'updated_at' => null,
                                'user_name' => $user->user_name,
                                'email' => $user->email,
                                'date' => $date,
                                'attendance_status' => 'absent',
                            ];
                        }
                    }
                    $cursor->addDay();
                }
            }

            $merged = array_merge($presentRows, $absentRows);
            usort(
                $merged,
                fn($a, $b) =>
                strcmp(
                    $b['clockIn'] ?? $b['date'] ?? '0000-00-00',
                    $a['clockIn'] ?? $a['date'] ?? '0000-00-00'
                )
            );

            // ── 5. Paginate ───────────────────────────────────────────────────────
            $total = count($merged);
            $pages = (int) ceil($total / $limit);
            $pagedData = array_slice($merged, $offset, $limit);

            return [
                'status' => 'success',
                'message' => 'Attendance records fetched successfully.',
                'data' => $pagedData,
                'meta' => [
                    'total' => $total,
                    'active_page' => $activePage,
                    'limit' => $limit,
                    'pages' => $pages,
                ],
                'kpi' => $class->Attendance(),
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
            $data->setAttribute(
                'disable_auto_checkout_request',
                DisableAutoCheckoutRequest::query()
                    ->where('user_id', $auth_id)
                    ->whereDate('request_date', Carbon::today())
                    ->first()
            );
            return ['data' => $data, 'success' => true];
        } else {
            return ['success' => false, 'message' => "clock out not start"];
        }
    }

    public function autoCheckoutOpenAttendances(?Carbon $forDate = null): array
    {
        $forDate = $forDate ?? Carbon::today();
        $clockOutAt = $forDate->copy()->setTime(19, 0, 0);

        $records = $this->module::query()
            ->whereNull('clockOut')
            ->whereDate('clockIn', $forDate->toDateString())
            ->whereNotIn('usr_id', function ($query) use ($forDate) {
                $query->select('user_id')
                    ->from('disable_auto_checkout_requests')
                    ->where('status', DisableAutoCheckoutStatus::Approved->value)
                    ->whereDate('request_date', $forDate->toDateString());
            })
            ->get();

        $checkedOut = 0;
        foreach ($records as $attendance) {
            $updated = $attendance->update([
                'clockOut' => $clockOutAt,
                'clockOut_latitude' => $attendance->clockIn_latitude,
                'clockOut_longitude' => $attendance->clockIn_longitude,
                'clockOut_address' => $attendance->clockIn_address,
            ]);

            if ($updated) {
                $checkedOut++;
            }
        }

        return [
            'date' => $forDate->toDateString(),
            'eligible' => $records->count(),
            'checked_out' => $checkedOut,
        ];
    }
}