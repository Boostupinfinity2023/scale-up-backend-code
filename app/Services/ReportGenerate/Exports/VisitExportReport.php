<?php

namespace App\Services\ReportGenerate\Exports;

use Illuminate\Support\Facades\DB;
use App\Traits\UserHierarchy;

class VisitExportReport
{
    private $progressCallback;

    public function __construct($progressCallback = null)
    {
        $this->progressCallback = $progressCallback;
    }

    protected function applyFilters($query, array $filters)
    {
        return $query->when(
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

            ->when(
                !empty($filters["created_at"]["from"]) && !empty($filters["created_at"]["to"]),
                fn($q) =>
                $q->whereBetween("visit_schedules.created_at", [
                    $filters["created_at"]["from"] . ' 00:00:00',
                    $filters["created_at"]["to"] . ' 23:59:59',
                ])
            )

            ->when(
                (isset($filters['is_prospective']) && $filters['is_prospective'] !== '' && $filters['is_prospective'] !== null)
                || (isset($filters['isProspective']) && $filters['isProspective'] !== '' && $filters['isProspective'] !== null),
                function ($q) use ($filters) {
                    $raw = $filters['is_prospective'] ?? $filters['isProspective'];
                    $isProspective = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    if ($isProspective === null) {
                        if ($raw === '1' || $raw === 1 || strtolower(trim((string)$raw)) === 'yes') {
                            $isProspective = true;
                        } elseif ($raw === '0' || $raw === 0 || strtolower(trim((string)$raw)) === 'no') {
                            $isProspective = false;
                        }
                    }

                    if ($isProspective !== null) {
                        if ($isProspective) {
                            $q->whereIn('visit_schedules.reference_type', ['Dealer', 'Architect', 'Mason'])
                              ->where('companies.is_prospective', 1);
                        } else {
                            $q->whereIn('visit_schedules.reference_type', ['Dealer', 'Architect', 'Mason'])
                              ->where(function ($sub) {
                                  $sub->where('companies.is_prospective', 0)
                                      ->orWhereNull('companies.is_prospective');
                              });
                        }
                    }
                }
            );
    }

    protected function baseQuery(array $filters)
    {
        $query = DB::table('visit_schedules')
            ->leftJoin('requirement_bucket', function ($join) {
                $join->on('requirement_bucket.source_id', '=', 'visit_schedules.id')
                    ->where('requirement_bucket.source_type', '=', 'visit');
            })

            ->leftJoin(
                'visit_schedules_status',
                'visit_schedules_status.id',
                '=',
                'visit_schedules.status'
            )

            ->leftJoin('users', 'users.id', '=', 'visit_schedules.user_id')

            ->leftJoin('leads', function ($join) {
                $join->on('leads.id', '=', 'visit_schedules.reference_id')
                    ->where('visit_schedules.reference_type', '=', 'lead');
            })

            ->leftJoin('companies', function ($join) {
                $join->on('companies.id', '=', 'visit_schedules.reference_id')
                    ->whereRaw("
                    visit_schedules.reference_type 
                    IN ('Dealer','Architect','Mason')
                ");
            });

        UserHierarchy::applyUserScope($query);

        return $this->applyFilters($query, $filters);
    }


    protected function reportQuery(array $filters)
    {
        return $this->baseQuery($filters)

            ->select(
                'visit_schedules.*',

                DB::raw("
                CASE 
                    WHEN visit_schedules.reference_type = 'lead'
                        THEN leads.customer_name

                    WHEN visit_schedules.reference_type 
                        IN ('Dealer','Architect','Mason')
                        THEN companies.owner_name

                    ELSE NULL
                END AS customer_name
            "),

                DB::raw("
                CASE 
                    WHEN visit_schedules.reference_type = 'lead'
                        THEN leads.phone_number

                    WHEN visit_schedules.reference_type 
                        IN ('Dealer','Architect','Mason')
                        THEN companies.phone

                    ELSE NULL
                END AS customer_phone
            "),

                DB::raw("
                CASE 
                    WHEN visit_schedules.reference_type IN ('Dealer','Architect','Mason')
                        THEN COALESCE(companies.is_prospective, 0)
                    ELSE NULL
                END AS is_prospective
            "),

                'visit_schedules_status.status_name as visit_status',
                'users.user_name as assigned_person_name',
                'users.email as assigned_person_email',

                DB::raw('COUNT(requirement_bucket.id) as total_requirement')
            )

            ->groupBy('visit_schedules.id');
    }

    /*
    |--------------------------------------------------------------------------
    | COUNT FOR PROGRESS
    |--------------------------------------------------------------------------
    */
    public function getCount(array $filters): int
    {
        return $this->baseQuery($filters)
            ->distinct('visit_schedules.id')
            ->count('visit_schedules.id');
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
            'Is Prospective',
            'Customer Name',
            'Customer Phone',
            'Visit Mode',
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

        $this->reportQuery($filters)
            ->orderByDesc('visit_schedules.id')
            ->chunk(300, function ($rows) use ($handle, &$sr) {

                foreach ($rows as $row) {

                    $visitMode = !empty($row->visit_mode)
                        ? (strtolower($row->visit_mode) === 'online' ? 'Online' : (in_array(strtolower($row->visit_mode), ['visit', 'offline']) ? 'Offline' : ucfirst($row->visit_mode)))
                        : 'N/A';

                    fputcsv($handle, [
                        $sr++,
                        $row->id,
                        $row->location,
                        $row->reference_id,
                        $row->reference_type,
                        in_array($row->reference_type, ['Dealer', 'Architect', 'Mason'])
                            ? ((!empty($row->is_prospective) && ($row->is_prospective == 1 || $row->is_prospective === true || $row->is_prospective === '1')) ? 'Yes' : 'No')
                            : '-',
                        $row->customer_name ?? 'N/A',
                        $row->customer_phone ?? 'N/A',
                        $visitMode,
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
