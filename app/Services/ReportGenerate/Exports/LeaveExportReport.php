<?php

namespace App\Services\ReportGenerate\Exports;

use Illuminate\Support\Facades\DB;

class LeaveExportReport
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
        return DB::table('usr_leaves')
            ->leftJoin('users', 'usr_leaves.user_id', '=', 'users.id')

            ->when(
                !empty($filters['user_id']),
                fn($q) =>
                $q->where('users.user_name', $filters['user_id'])
            )

            ->when(
                !empty($filters['leave_type']),
                fn($q) =>
                $q->where('usr_leaves.leave_type', $filters['leave_type'])
            )

            ->when(
                !empty($filters['from_date']) && !empty($filters['to_date']),
                fn($q) => $q->whereBetween('usr_leaves.from_date', [
                    $filters['from_date'],
                    $filters['to_date'] . ' 23:59:59'
                ])
            )

            ->when(
                !empty($filters['leave_duration']),
                fn($q) =>
                $q->where('usr_leaves.leave_duration', $filters['leave_duration'])
            )

            ->when(
                !empty($filters['status']),
                fn($q) =>
                $q->where('usr_leaves.status', $filters['status'])
            )

            ->count();
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT LEAVE REPORT
    |--------------------------------------------------------------------------
    */
    public function export($handle, array $filters): void
    {
        fputcsv($handle, [
            'Sr No',
            'Leave ID',
            'Employee Name',
            'Leave Type',
            'Leave Duration',
            'From Date',
            'To Date',
            'Reason',
            'Status',
            'Created At',
            'Updated At'
        ]);

        $sr = 1;

        DB::table('usr_leaves')
            ->leftJoin('users', 'usr_leaves.user_id', '=', 'users.id')

            ->when(
                !empty($filters['user_id']),
                fn($q) =>
                $q->where('users.user_name', $filters['user_id'])
            )

            ->when(
                !empty($filters['leave_type']),
                fn($q) =>
                $q->where('usr_leaves.leave_type', $filters['leave_type'])
            )

            ->when(
                !empty($filters['from_date']) && !empty($filters['to_date']),
                fn($q) => $q->whereBetween('usr_leaves.from_date', [
                    $filters['from_date'],
                    $filters['to_date'] . ' 23:59:59'
                ])
            )

            ->when(
                !empty($filters['leave_duration']),
                fn($q) =>
                $q->where('usr_leaves.leave_duration', $filters['leave_duration'])
            )

            ->when(
                !empty($filters['status']),
                fn($q) =>
                $q->where('usr_leaves.status', $filters['status'])
            )

            ->select(
                'usr_leaves.*',
                'users.user_name as user_name'
            )

            ->orderByDesc('usr_leaves.id')

            ->chunk(300, function ($rows) use ($handle, &$sr) {

                foreach ($rows as $row) {

                    fputcsv($handle, [
                        $sr++,
                        $row->id,
                        $row->user_name,
                        $row->leave_type,
                        $row->leave_duration,
                        $row->from_date,
                        $row->to_date,
                        $row->reason ?? '-',
                        $row->status ?? '-',
                        $row->created_at,
                        $row->updated_at
                    ]);
                }

                if ($this->progressCallback) {
                    call_user_func($this->progressCallback, count($rows));
                }
            });
    }
}
