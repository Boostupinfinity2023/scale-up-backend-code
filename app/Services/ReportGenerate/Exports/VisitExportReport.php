<?php

namespace App\Services\ReportGenerate\Exports;

use Illuminate\Support\Facades\DB;

class VisitExportReport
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
        return DB::table('visit_schedules')

            ->when(
                !empty($filters["id"]),
                fn($q) =>
                $q->where("visit_schedules.id", $filters["id"])
            )

            ->when(
                !empty($filters["source_id"]),
                fn($q) =>
                $q->where("visit_schedules.reference_id", $filters["source_id"])
            )

            ->when(
                !empty($filters["visit_type"]),
                fn($q) =>
                $q->where("visit_schedules.visit_type", trim($filters["visit_type"]))
            )

            ->when(
                !empty($filters["visit_mode"]),
                fn($q) =>
                $q->where("visit_schedules.visit_mode", $filters["visit_mode"])
            )

            ->when(
                !empty($filters["visit_entries_type"]),
                fn($q) =>
                $q->where("visit_schedules.reference_type", trim($filters["visit_entries_type"]))
            )

            ->when(
                !empty($filters["priority"]),
                fn($q) =>
                $q->where("visit_schedules.priority", $filters["priority"])
            )

            ->when(
                !empty($filters["dateRange"]["from"]),
                fn($q) =>
                $q->where("visit_schedules.followup_date_from", '>=', $filters["dateRange"]["from"] . ' 00:00:00')
            )

            ->when(
                !empty($filters["dateRange"]["to"]),
                fn($q) =>
                $q->where("visit_schedules.followup_date_to", '<=', $filters["dateRange"]["to"] . ' 23:59:59')
            )

            ->count();
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT VISIT REPORT
    |--------------------------------------------------------------------------
    */
    public function export($handle, array $filters): void
    {
        fputcsv($handle, [
            'Sr No',
            'Visit ID',
            'Location',
            'Reference ID',
            'Reference Type',
            'Customer Name',
            'Visit Type',
            'Priority',
            'Assigned Person',
            'Assigned Person Email',
            'Followup From',
            'Followup To',
            'Time',
            'Total Requirement',
            'Created At'
        ]);

        $sr = 1;

        DB::table('visit_schedules')

            ->leftJoin('requirement_bucket', function ($join) {
                $join->on('requirement_bucket.source_id', '=', 'visit_schedules.id')
                    ->where('requirement_bucket.source_type', '=', 'visit');
            })

            ->leftJoin('visit_schedules_status', 'visit_schedules_status.id', '=', 'visit_schedules.status')

            ->leftJoin('users', 'users.id', '=', 'visit_schedules.user_id')

            ->leftJoin('leads', function ($join) {
                $join->on('leads.id', '=', 'visit_schedules.reference_id')
                    ->where('visit_schedules.reference_type', '=', 'lead');
            })

            ->leftJoin('companies', function ($join) {
                $join->on('companies.id', '=', 'visit_schedules.reference_id')
                    ->whereRaw("visit_schedules.reference_type IN ('Dealer','Architect','Mason')");
            })

            /*
            |--------------------------------------------------------------------------
            | FILTERS
            |--------------------------------------------------------------------------
            */
            ->when(
                !empty($filters["id"]),
                fn($q) =>
                $q->where("visit_schedules.id", $filters["id"])
            )

            ->when(
                !empty($filters["source_id"]),
                fn($q) =>
                $q->where("visit_schedules.reference_id", $filters["source_id"])
            )

            ->when(
                !empty($filters["visit_type"]),
                fn($q) =>
                $q->where("visit_schedules.visit_type", trim($filters["visit_type"]))
            )

            ->when(
                !empty($filters["visit_mode"]),
                fn($q) =>
                $q->where("visit_schedules.visit_mode", $filters["visit_mode"])
            )

            ->when(
                !empty($filters["visit_entries_type"]),
                fn($q) =>
                $q->where("visit_schedules.reference_type", trim($filters["visit_entries_type"]))
            )

            ->when(
                !empty($filters["priority"]),
                fn($q) =>
                $q->where("visit_schedules.priority", $filters["priority"])
            )

            ->when(
                !empty($filters["dateRange"]["from"]),
                fn($q) =>
                $q->where("visit_schedules.followup_date_from", '>=', $filters["dateRange"]["from"] . ' 00:00:00')
            )

            ->when(
                !empty($filters["dateRange"]["to"]),
                fn($q) =>
                $q->where("visit_schedules.followup_date_to", '<=', $filters["dateRange"]["to"] . ' 23:59:59')
            )

            ->select(
                'visit_schedules.*',

                DB::raw("
                    CASE 
                        WHEN visit_schedules.reference_type = 'lead' THEN leads.customer_name
                        WHEN visit_schedules.reference_type IN ('Dealer','Architect','Mason') THEN companies.owner_name
                        ELSE NULL
                    END AS customer_name
                "),

                'visit_schedules_status.status_name as visit_status',
                'users.user_name as assigned_person_name',
                'users.email as assigned_person_email',

                DB::raw('COUNT(requirement_bucket.id) as total_requirement')
            )

            ->groupBy(
                'visit_schedules.id',
                'visit_schedules.purpose',
                'visit_schedules.location',
                'visit_schedules.reference_id',
                'visit_schedules.visit_type',
                'visit_schedules.reference_type',
                'visit_schedules.user_id',
                'visit_schedules.status',
                'visit_schedules.visit_mode',
                'visit_schedules.priority',
                'visit_schedules.followup_date_from',
                'visit_schedules.followup_date_to',
                'visit_schedules.time',
                'visit_schedules.created_at',
                'visit_schedules.updated_at',
                'visit_schedules_status.status_name',
                'users.user_name',
                'users.email',
                'companies.owner_name',
                'leads.customer_name'
            )

            ->orderByDesc('visit_schedules.id')

            ->chunk(300, function ($rows) use ($handle, &$sr) {

                foreach ($rows as $row) {

                    fputcsv($handle, [
                        $sr++,
                        $row->id,
                        $row->location,
                        $row->reference_id,
                        $row->reference_type,
                        $row->customer_name,
                        $row->visit_type,
                        $row->priority,
                        $row->assigned_person_name,
                        $row->assigned_person_email,
                        $row->followup_date_from,
                        $row->followup_date_to,
                        $row->time,
                        $row->total_requirement,
                        $row->created_at
                    ]);
                }

                if ($this->progressCallback) {
                    call_user_func($this->progressCallback, count($rows));
                }
            });
    }
}
