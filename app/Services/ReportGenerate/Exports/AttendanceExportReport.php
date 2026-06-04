<?php

namespace App\Services\ReportGenerate\Exports;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Traits\UserHierarchy;
use App\Models\User;

class AttendanceExportReport
{
    private $progressCallback;

    public function __construct($progressCallback = null)
    {
        $this->progressCallback = $progressCallback;
    }

    protected function attendanceFilter($query, $filters)
    {
        return $query
            ->when(!empty($filters["user_id"]),    fn($q) => $q->where("users.id",                   $filters["user_id"]))
            ->when(!empty($filters["work_mode"]),  fn($q) => $q->where("attendance_sheet.work_mode", $filters["work_mode"]))
            ->when(!empty($filters["name"]),       fn($q) => $q->where("users.user_name", "like", "%" . trim($filters["name"])  . "%"))
            ->when(!empty($filters["email"]),      fn($q) => $q->where("users.email",     "like", "%" . trim($filters["email"]) . "%"))
            ->when(
                !empty($filters["dateRange"]["from"]) && !empty($filters["dateRange"]["to"]),
                fn($q) => $q->whereBetween("attendance_sheet.clockIn", [
                    $filters["dateRange"]["from"] . " 00:00:00",
                    $filters["dateRange"]["to"]   . " 23:59:59",
                ])
            );
    }

    protected function baseQuery($filters)
    {
        $query = $this->attendanceFilter(
            DB::table('attendance_sheet')
                ->leftJoin('users', 'users.id', '=', 'attendance_sheet.usr_id'),
            $filters
        );

        return UserHierarchy::applyUserScope($query, 'users');
    }

    // ── Fetch all present rows ────────────────────────────────────────────────
    private function getPresentRows(array $filters): array
    {
        return $this->baseQuery($filters)
            ->select(
                'attendance_sheet.*',
                'users.user_name',
                'users.email',
                DB::raw("DATE(attendance_sheet.clockIn) as date")
            )
            ->orderByDesc('attendance_sheet.clockIn')
            ->get()
            ->map(fn($row) => (array) $row + ['attendance_status' => 'present'])
            ->toArray();
    }

    // ── Fetch all absent rows ─────────────────────────────────────────────────
    private function getAbsentRows(array $filters, array $presentLookup): array
    {
        // Skip absent if work_mode filter is active (absent rows have no work_mode)
        if (!empty($filters["work_mode"])) return [];

        $dateFrom = $filters["dateRange"]["from"] ?? now()->toDateString();
        $dateTo   = $filters["dateRange"]["to"]   ?? now()->toDateString();

        $users = User::where('status', 'active')
            ->when(!empty($filters["user_id"]), fn($q) => $q->where('id',        $filters["user_id"]))
            ->when(!empty($filters["name"]),    fn($q) => $q->where('user_name', 'like', '%' . trim($filters["name"])  . '%'))
            ->when(!empty($filters["email"]),   fn($q) => $q->where('email',     'like', '%' . trim($filters["email"]) . '%'))
            ->get(['id', 'user_name', 'email']);

        $absentRows = [];
        $cursor     = Carbon::parse($dateFrom);
        $end        = Carbon::parse($dateTo);

        while ($cursor->lte($end)) {
            $date = $cursor->toDateString();
            foreach ($users as $user) {
                if (!isset($presentLookup[$user->id . '_' . $date])) {
                    $absentRows[] = [
                        'id'                 => null,
                        'usr_id'             => $user->id,
                        'user_name'          => $user->user_name,
                        'email'              => $user->email,
                        'work_mode'          => null,
                        'clockIn'            => null,
                        'clockIn_latitude'   => null,
                        'clockIn_longitude'  => null,
                        'clockIn_address'    => null,
                        'clockOut'           => null,
                        'clockOut_latitude'  => null,
                        'clockOut_longitude' => null,
                        'clockOut_address'   => null,
                        'created_at'         => null,
                        'date'               => $date,
                        'attendance_status'  => 'absent',
                    ];
                }
            }
            $cursor->addDay();
        }

        return $absentRows;
    }

    /*
    |--------------------------------------------------------------------------
    | COUNT FOR PROGRESS
    |--------------------------------------------------------------------------
    */
    public function getCount(array $filters): int
    {
        $presentRows = $this->getPresentRows($filters);

        // Build lookup for absent count
        $presentLookup = [];
        foreach ($presentRows as $row) {
            $date = Carbon::parse($row['clockIn'])->toDateString();
            $presentLookup[$row['usr_id'] . '_' . $date] = true;
        }

        $absentRows = $this->getAbsentRows($filters, $presentLookup);

        return count($presentRows) + count($absentRows);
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
            'Date',
            'Clock In',
            'Clock In Latitude',
            'Clock In Longitude',
            'Clock In Address',
            'Clock Out',
            'Clock Out Latitude',
            'Clock Out Longitude',
            'Clock Out Address',
            'Total Working Hours',
            'Status',
            'Created At',
        ]);

        // ── 1. Present rows ───────────────────────────────────────────────────
        $presentRows = $this->getPresentRows($filters);

        // ── 2. Build lookup ───────────────────────────────────────────────────
        $presentLookup = [];
        foreach ($presentRows as $row) {
            $date = Carbon::parse($row['clockIn'])->toDateString();
            $presentLookup[$row['usr_id'] . '_' . $date] = true;
        }

        // ── 3. Absent rows ────────────────────────────────────────────────────
        $absentRows = $this->getAbsentRows($filters, $presentLookup);

        // ── 4. Merge & sort by date desc ──────────────────────────────────────
        $merged = array_merge($presentRows, $absentRows);
        usort(
            $merged,
            fn($a, $b) =>
            strcmp(
                $b['clockIn'] ?? $b['date'] ?? '0000-00-00',
                $a['clockIn'] ?? $a['date'] ?? '0000-00-00'
            )
        );

        // ── 5. Write rows ─────────────────────────────────────────────────────
        $sr    = 1;
        $batch = 0;

        foreach ($merged as $row) {

            $workingHours = '-';
            if (!empty($row['clockIn']) && !empty($row['clockOut'])) {
                $workingHours = Carbon::parse($row['clockIn'])
                    ->diff(Carbon::parse($row['clockOut']))
                    ->format('%H:%I:%S');
            }

            fputcsv($handle, [
                $sr++,
                $row['usr_id'],
                $row['user_name'],
                $row['email'],
                $row['work_mode']          ?? '-',
                $row['date']               ?? '-',
                $row['clockIn']            ?? '-',
                $row['clockIn_latitude']   ?? '-',
                $row['clockIn_longitude']  ?? '-',
                $row['clockIn_address']    ?? '-',
                $row['clockOut']           ?? '-',
                $row['clockOut_latitude']  ?? '-',
                $row['clockOut_longitude'] ?? '-',
                $row['clockOut_address']   ?? '-',
                $workingHours,
                $row['attendance_status'],
                $row['created_at']         ?? '-',
            ]);

            $batch++;

            // Fire progress every 300 rows
            if ($this->progressCallback && $batch % 300 === 0) {
                call_user_func($this->progressCallback, 300);
            }
        }

        // Fire remaining
        if ($this->progressCallback && $batch % 300 !== 0) {
            call_user_func($this->progressCallback, $batch % 300);
        }
    }
}
