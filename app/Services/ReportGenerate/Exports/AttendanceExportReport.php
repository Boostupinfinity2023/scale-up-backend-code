<?php

namespace App\Services\ReportGenerate\Exports;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AttendanceExportReport
{
    private $progressCallback;

    public function __construct($progressCallback = null)
    {
        $this->progressCallback = $progressCallback;
    }

    /*
    |--------------------------------------------------------------------------
    | COUNT FOR PROGRESS
    |--------------------------------------------------------------------------
    */
    public function getCount(array $filters): int
    {
        return DB::table('attendance_sheet')
            ->leftJoin('users', 'users.id', '=', 'attendance_sheet.usr_id')

            ->when(
                !empty($filters["user_id"]),
                fn($q) =>
                $q->where("users.id", $filters["user_id"])
            )

            ->when(
                !empty($filters["work_mode"]),
                fn($q) =>
                $q->where("attendance_sheet.work_mode", $filters["work_mode"])
            )

            ->when(
                !empty($filters["name"]),
                fn($q) =>
                $q->where("users.user_name", "like", "%" . trim($filters["name"]) . "%")
            )

            ->when(
                !empty($filters["email"]),
                fn($q) =>
                $q->where("users.email", "like", "%" . trim($filters["email"]) . "%")
            )

            ->when(
                !empty($filters["dateRange"]["from"]) && !empty($filters["dateRange"]["to"]),
                fn($q) => $q->whereBetween("attendance_sheet.clockIn", [
                    $filters["dateRange"]["from"] . " 00:00:00",
                    $filters["dateRange"]["to"] . " 23:59:59",
                ])
            )

            ->count();
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT ATTENDANCE
    |--------------------------------------------------------------------------
    */
    public function export($handle, array $filters): void
    {
        fputcsv($handle, [
            'Sr No',
            'User ID',
            'Employee Name',
            'Email',
            'Work Mode',
            'Clock In',
            'Clock In Latitude',
            'Clock In Longitude',
            'Clock In Address',
            'Clock Out',
            'Clock Out Latitude',
            'Clock Out Longitude',
            'Clock Out Address',
            'Total Working Hours',
            'Created At'
        ]);

        $sr = 1;

        DB::table('attendance_sheet')
            ->leftJoin('users', 'users.id', '=', 'attendance_sheet.usr_id')

            ->when(
                !empty($filters["user_id"]),
                fn($q) =>
                $q->where("users.id", $filters["user_id"])
            )

            ->when(
                !empty($filters["work_mode"]),
                fn($q) =>
                $q->where("attendance_sheet.work_mode", $filters["work_mode"])
            )

            ->when(
                !empty($filters["name"]),
                fn($q) =>
                $q->where("users.user_name", "like", "%" . trim($filters["name"]) . "%")
            )

            ->when(
                !empty($filters["email"]),
                fn($q) =>
                $q->where("users.email", "like", "%" . trim($filters["email"]) . "%")
            )

            ->when(
                !empty($filters["dateRange"]["from"]) && !empty($filters["dateRange"]["to"]),
                fn($q) => $q->whereBetween("attendance_sheet.clockIn", [
                    $filters["dateRange"]["from"] . " 00:00:00",
                    $filters["dateRange"]["to"] . " 23:59:59",
                ])
            )

            ->select(
                'attendance_sheet.*',
                'users.user_name',
                'users.email'
            )

            ->orderByDesc('attendance_sheet.id')

            ->chunk(300, function ($rows) use ($handle, &$sr) {

                foreach ($rows as $row) {

                    $workingHours = '-';

                    if (!empty($row->clockIn) && !empty($row->clockOut)) {
                        $clockIn = Carbon::parse($row->clockIn);
                        $clockOut = Carbon::parse($row->clockOut);
                        $workingHours = $clockIn->diff($clockOut)->format('%H:%I:%S');
                    }

                    fputcsv($handle, [
                        $sr++,
                        $row->usr_id,
                        $row->user_name,
                        $row->email,
                        $row->work_mode,
                        $row->clockIn,
                        $row->clockIn_latitude,
                        $row->clockIn_longitude,
                        $row->clockIn_address,
                        $row->clockOut,
                        $row->clockOut_latitude,
                        $row->clockOut_longitude,
                        $row->clockOut_address,
                        $workingHours,
                        $row->created_at
                    ]);
                }

                if ($this->progressCallback) {
                    call_user_func($this->progressCallback, count($rows));
                }
            });
    }
}
