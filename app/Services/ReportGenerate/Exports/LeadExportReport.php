<?php

namespace App\Services\ReportGenerate\Exports;

use Illuminate\Support\Facades\DB;

class LeadExportReport
{
    private $progressCallback;

    public function __construct($progressCallback = null)
    {
        $this->progressCallback = $progressCallback;
    }

    public function getCount(array $filters): int
    {
        return DB::table('leads')
            ->when(
                !empty($filters['leadId']),
                fn($q) =>
                $q->where('id', trim($filters['leadId']))
            )
            ->when(
                !empty($filters['customerName']),
                fn($q) =>
                $q->where('customer_name', 'like', '%' . trim($filters['customerName']) . '%')
            )
            ->when(
                !empty($filters['phoneNumber']),
                fn($q) =>
                $q->where('phone_number', 'like', '%' . trim($filters['phoneNumber']) . '%')
            )
            ->when(
                !empty($filters['email']),
                fn($q) =>
                $q->where('email', 'like', '%' . trim($filters['email']) . '%')
            )
            ->when(
                !empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to']),
                fn($q) => $q->whereBetween('created_at', [
                    $filters['dateRange']['from'] . ' 00:00:00',
                    $filters['dateRange']['to'] . ' 23:59:59',
                ])
            )
            ->count();
    }

    public function export($handle, array $filters): void
    {
        fputcsv($handle, [
            'Sr No.',
            'Lead ID',
            'Lead Source',
            'Lead Name',
            'Phone Number',
            'Estimated Purchase Quantity',
            'Estimated Purchase Date',
            'Pincode',
            'District',
            'Taluka',
            'State',
            'Address',
            'Assigned to',
            'Assigned to Role',
            'Category',
            'Comment',
            'Latest Activity',
            'Created By',
            'Lead Created By Role',
            'Created By Name',
            'Created By Phone',
            'Updated By',
            'Lead creation Date',
            'Latest Activity Date',
            'Distributor code',
            'Distributor name',
            'Lead Verify Status',
            'Lead Assigned Name',
            'Lead Assigned phone',
            'Convered by Dealer code',
            'converted by Dealer name',
            'Dealer District'
        ]);

        $sr = 1;

        DB::table('leads')

            ->leftJoin('users as assigned_user', 'assigned_user.id', '=', 'leads.agent_id')

            // Lead Creator Log
            ->leftJoin(DB::raw('(
            SELECT lc1.*
            FROM lead_logs lc1
            INNER JOIN (
                SELECT lead_id, MAX(id) as max_id
                FROM lead_logs
                WHERE type = "lead_created"
                GROUP BY lead_id
            ) lc2 ON lc1.id = lc2.max_id
        ) as created_log'), 'created_log.lead_id', '=', 'leads.id')

            ->leftJoin('users as created_user', 'created_user.id', '=', 'created_log.user_id')

            // Latest Comment Log
            ->leftJoin(DB::raw('(
                SELECT cm1.*
                FROM lead_logs cm1
                INNER JOIN (
                    SELECT lead_id, MAX(id) as max_id
                    FROM lead_logs
                    WHERE type = "comment_added"
                    GROUP BY lead_id
                ) cm2 ON cm1.id = cm2.max_id
        ) as latest_comment_log'), 'latest_comment_log.lead_id', '=', 'leads.id')

            ->leftJoin('users as updated_user', 'updated_user.id', '=', 'latest_comment_log.user_id')

            // Assigned Company
            ->leftJoin('companies as assigned_company', 'assigned_company.id', '=', 'leads.assign_dealer')

            // Lead Source Company
            ->leftJoin('companies as source_company', 'source_company.id', '=', 'leads.lead_source_id')

            ->when(
                !empty($filters['leadId']),
                fn($q) =>
                $q->where('leads.id', trim($filters['leadId']))
            )
            ->when(
                !empty($filters['customerName']),
                fn($q) =>
                $q->where('leads.customer_name', 'like', '%' . trim($filters['customerName']) . '%')
            )
            ->when(
                !empty($filters['phoneNumber']),
                fn($q) =>
                $q->where('leads.phone_number', 'like', '%' . trim($filters['phoneNumber']) . '%')
            )
            ->when(
                !empty($filters['email']),
                fn($q) =>
                $q->where('leads.email', 'like', '%' . trim($filters['email']) . '%')
            )
            ->when(
                !empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to']),
                fn($q) => $q->whereBetween('leads.created_at', [
                    $filters['dateRange']['from'] . ' 00:00:00',
                    $filters['dateRange']['to'] . ' 23:59:59',
                ])
            )

            ->select(
                'leads.*',

                'assigned_user.user_name as assigned_name',
                'assigned_user.contact_number as assigned_phone',
                'assigned_user.role_id as assigned_role',

                'created_user.user_name as created_by_name',
                'created_user.contact_number as created_by_phone',
                'created_user.role_id as created_by_role',

                'updated_user.user_name as updated_by_name',

                'latest_comment_log.description as latest_comment',
                'latest_comment_log.created_at as latest_activity_date',

                'assigned_company.owner_name as assigned_company_name',
                'assigned_company.phone as assigned_company_phone',

                'source_company.id as source_company_code',
                'source_company.owner_name as source_company_name',
                'source_company.city as source_company_district'
            )
            ->orderByDesc('leads.id')
            ->chunk(300, function ($rows) use ($handle, &$sr) {

                foreach ($rows as $row) {
                    fputcsv($handle, [
                        $sr++,
                        $row->id,
                        $row->lead_source_type,
                        $row->customer_name,
                        $row->phone_number,
                        $row->deal_quantity . ' ' . $row->deal_unit,
                        $row->expected_purchase_date,
                        $row->pin_code,
                        $row->district,
                        $row->taluka,
                        $row->state,
                        $row->address,
                        $row->assigned_name,
                        $this->resolveRole($row->assigned_role),
                        $row->client_interest,
                        $row->latest_comment,
                        $row->remarks,
                        $row->created_by_name,
                        $this->resolveRole($row->created_by_role),
                        $row->created_by_name,
                        $row->created_by_phone,
                        $row->updated_by_name,
                        $row->created_at,
                        $row->latest_activity_date,
                        $row->source_company_code,
                        $row->source_company_name,
                        $row->lead_status,
                        $row->assigned_company_name,
                        $row->assigned_company_phone,
                        $row->source_company_code,
                        $row->source_company_name,
                        $row->source_company_district,
                    ]);
                }

                if ($this->progressCallback) {
                    call_user_func($this->progressCallback, count($rows));
                }
            });
    }

    private function resolveRole($roleId): string
    {
        if (empty($roleId)) {
            return 'N/A';
        }

        static $roles = null;

        if ($roles === null) {
            $roles = DB::table('usr_roles')
                ->pluck('role_name', 'id')
                ->toArray();
        }

        return $roles[$roleId] ?? 'N/A';
    }
}
