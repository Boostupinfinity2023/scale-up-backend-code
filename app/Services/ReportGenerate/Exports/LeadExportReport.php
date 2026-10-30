<?php

namespace App\Services\ReportGenerate\Exports;

use Illuminate\Support\Facades\DB;
use App\Traits\UserHierarchy;

class LeadExportReport
{
    private $progressCallback;

    public function __construct($progressCallback = null)
    {
        $this->progressCallback = $progressCallback;
    }

    public function applyFilters($query, array $filters)
    {
        return $query->when(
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
                !empty($filters['status']),
                fn($q) =>
                $q->where('leads.lead_status', $filters['status'])
            )

            ->when(
                !empty($filters['call_status']),
                fn($q) =>
                $q->where('leads.call_status', $filters['call_status'])
            )

            ->when(
                !empty($filters['state']),
                fn($q) =>
                $q->where('leads.state', 'like', '%' . $filters['state'] . '%')
            )

            ->when(
                !empty($filters['zone']),
                fn($q) =>
                $q->where('assigned_user.zone', $filters['zone'])
            )

            ->when(
                !empty($filters['client_interest']),
                fn($q) =>
                $q->where('leads.client_interest', $filters['client_interest'])
            )

            ->when(
                !empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to']),
                fn($q) => $q->whereBetween('leads.created_at', [
                    $filters['dateRange']['from'] . ' 00:00:00',
                    $filters['dateRange']['to'] . ' 23:59:59',
                ])
            )
            ->when(
                !empty($filters['calling_status']) && in_array($filters['calling_status'], ['pending', 'done', 'upcoming'], true),
                function ($q) use ($filters) {
                    $telecallerId = $filters['telecaller_id'] ?? null;

                    $hasCall = function ($sub) use ($telecallerId) {
                        $sub->select(DB::raw(1))
                            ->from('lead_comments as cc')
                            ->whereColumn('cc.source_id', 'leads.id')
                            ->where('cc.source_type', 'calling')
                            ->whereNull('cc.parent_id');
                        if (!empty($telecallerId)) {
                            $sub->where('cc.added_by', $telecallerId);
                        }
                    };

                    $hasFutureFollowup = function ($sub) use ($telecallerId) {
                        $sub->select(DB::raw(1))
                            ->from('lead_comments as cc')
                            ->whereColumn('cc.source_id', 'leads.id')
                            ->where('cc.source_type', 'calling')
                            ->whereNotNull('cc.followup_date')
                            ->whereRaw('cc.followup_date >= CURDATE()');
                        if (!empty($telecallerId)) {
                            $sub->where('cc.added_by', $telecallerId);
                        }
                    };

                    if ($filters['calling_status'] === 'pending') {
                        $q->whereNotExists($hasCall);
                    } elseif ($filters['calling_status'] === 'upcoming') {
                        $q->whereExists($hasCall)->whereExists($hasFutureFollowup);
                    } else {
                        $q->whereExists($hasCall)->whereNotExists($hasFutureFollowup);
                    }
                }
            );
    }

    private function baseQuery(array $filters)
    {
        $query = DB::table('leads')

            ->leftJoin('users as assigned_user', 'assigned_user.id', '=', 'leads.agent_id')

            ->leftJoin('users as created_user', 'created_user.id', '=', 'leads.create_by')

            ->leftJoin(DB::raw('(
                SELECT la1.*
                FROM lead_logs la1
                INNER JOIN (
                    SELECT lead_id, MAX(id) as max_id
                    FROM lead_logs
                    WHERE type IN ("lead_created","visit_created","comment_added","calling_comment","requirement_added","lead_status_updated")
                    GROUP BY lead_id
                ) la2 ON la1.id = la2.max_id
            ) as latest_activity_log'), 'latest_activity_log.lead_id', '=', 'leads.id')

            ->leftJoin('users as updated_user', 'updated_user.id', '=', 'latest_activity_log.user_id')

            ->leftJoin('lead_comments as lc', 'lc.id', '=', 'latest_activity_log.reference_id')

            ->leftJoin(DB::raw('(
                SELECT c1.source_id as lead_id, c1.comment as regular_comment
                FROM lead_comments c1
                INNER JOIN (
                    SELECT source_id, MAX(id) as max_id
                    FROM lead_comments
                    WHERE source_type != "calling"
                    GROUP BY source_id
                ) c2 ON c1.id = c2.max_id
            ) as latest_lead_comment'), 'latest_lead_comment.lead_id', '=', 'leads.id')

            ->leftJoin(DB::raw('(
                SELECT c1.source_id as lead_id, c1.comment as calling_remark, c1.created_at as calling_remark_date, c1.added_by as calling_added_by_id
                FROM lead_comments c1
                INNER JOIN (
                    SELECT source_id, MAX(id) as max_id
                    FROM lead_comments
                    WHERE source_type = "calling"
                    GROUP BY source_id
                ) c2 ON c1.id = c2.max_id
            ) as latest_calling'), 'latest_calling.lead_id', '=', 'leads.id')

            ->leftJoin('users as calling_added_user', 'calling_added_user.id', '=', 'latest_calling.calling_added_by_id')

            ->leftJoin(DB::raw('(
                SELECT 
                    lead_id,
                    SUM(quantity) as converted_tonnage
                FROM (
                    SELECT source_id as lead_id, quantity
                    FROM requirement_bucket
                    WHERE source_type = "lead" AND status IN ("sold", "sale")
                    UNION ALL
                    SELECT vs.reference_id as lead_id, rb.quantity
                    FROM requirement_bucket rb
                    INNER JOIN visit_schedules vs ON vs.id = rb.source_id AND vs.reference_type = "lead"
                    WHERE rb.source_type = "visit" AND rb.status IN ("sold", "sale")
                ) as req_summary
                GROUP BY lead_id
            ) as converted_reqs'), 'converted_reqs.lead_id', '=', 'leads.id')

            ->leftJoin('companies as assigned_company', 'assigned_company.id', '=', 'leads.assign_dealer')

            ->leftJoin('companies as source_company', 'source_company.id', '=', 'leads.lead_source_id');


        $query = UserHierarchy::applyUserScope(
            $query,
            'assigned_user'
        );

        return $this->applyFilters($query, $filters);
    }


    public function getCount(array $filters): int
    {
        return $this->baseQuery($filters)->count();
    }

    public function export($handle, array $filters): void
    {
        fputcsv($handle, [
            'Sr No.',
            'Lead ID',
            'Lead Source',
            'Lead Source Code',
            'Lead Source Name',
            'Lead Name',
            'Phone Number',
            'Sq. Ft. (Construction Area)',
            'Cement Brand Name',
            'Deal Volume',
            'Conversion Tonnage',
            'Estimated Purchase Date',
            'Consumer Finance',
            'Pincode',
            'District',
            'Taluka',
            'State',
            'Address',
            'Assigned to',
            'Assigned to Role',
            'ASO Zone',
            'Category',
            'Calling Remarks',
            'Calling Add By',
            'Comment',
            'Latest Activity',
            'Created By',
            'Lead Created By Role',
            'Created By Name',
            'Created By Phone',
            'Updated By',
            'Lead creation Date',
            'Latest Activity Date',
            'Lead Verify Status',
            'Converted by Dealer code',
            'Converted by Dealer name',
            'Lead Assigned phone',
            'Dealer District',
            'Calling',
            'Calling Status',
        ]);

        $sr = 1;

        $this->baseQuery($filters)
            ->select(
                'leads.*',

                'assigned_user.user_name as assigned_name',
                'assigned_user.contact_number as assigned_phone',
                'assigned_user.role_id as assigned_role',
                'assigned_user.zone as assigned_zone',

                'created_user.user_name as created_by_name',
                'created_user.contact_number as created_by_phone',
                'created_user.role_id as created_by_role',

                'updated_user.user_name as updated_by_name',

                'latest_activity_log.type as latest_activity_type',
                'latest_activity_log.description as latest_activity_description',
                'latest_activity_log.created_at as latest_activity_date',

                'latest_lead_comment.regular_comment as latest_regular_comment',

                'latest_calling.calling_remark as latest_calling_remark',
                'calling_added_user.user_name as calling_added_by_name',
                'converted_reqs.converted_tonnage as converted_tonnage',

                'assigned_company.cmp_id as assigned_company_code',
                'assigned_company.id as assigned_company_code_id',
                'assigned_company.owner_name as assigned_company_name',
                'assigned_company.phone as assigned_company_phone',
                'assigned_company.city as assigned_company_district',

                'source_company.cmp_id as source_company_code',
                'source_company.id as source_company_code_id',
                'source_company.owner_name as source_company_name',
                'source_company.city as source_company_district',

                // CALLING STATUS
                DB::raw("
                    CASE
                        WHEN NOT EXISTS (
                            SELECT 1 FROM lead_comments lc_cs
                            WHERE lc_cs.source_id = leads.id
                              AND lc_cs.source_type = 'calling'
                              AND lc_cs.parent_id IS NULL
                        ) THEN 'Pending'
                        WHEN EXISTS (
                            SELECT 1 FROM lead_comments lc_cs
                            WHERE lc_cs.source_id = leads.id
                              AND lc_cs.source_type = 'calling'
                              AND lc_cs.followup_date IS NOT NULL
                              AND lc_cs.followup_date >= CURDATE()
                        ) THEN 'Upcoming'
                        ELSE 'Done'
                    END as calling_status
                ")
            )
            ->orderByDesc('leads.id')
            ->chunk(300, function ($rows) use ($handle, &$sr) {

                foreach ($rows as $row) {

                    $latestActivity = $this->formatLatestActivity($row);

                    $dealVolume = !empty($row->deal_quantity)
                        ? ($row->deal_quantity . (!empty($row->deal_unit) ? ' ' . $row->deal_unit : ''))
                        : 'N/A';

                    $conversionTonnage = $row->converted_tonnage !== null
                        ? ($row->converted_tonnage . (!empty($row->deal_unit) ? ' ' . $row->deal_unit : ''))
                        : (in_array(strtolower($row->lead_status ?? ''), ['won', 'sold']) && !empty($row->deal_quantity)
                            ? ($row->deal_quantity . (!empty($row->deal_unit) ? ' ' . $row->deal_unit : ''))
                            : '0');

                    $sourceCode = $row->source_company_code
                        ?? ($row->lead_source_type === 'Self' ? 'Self' : ($row->source_company_code_id ?? 'N/A'));
                    $sourceName = $row->source_company_name
                        ?? ($row->lead_source_type === 'Self' ? 'Self' : 'N/A');

                    $callingRemarks = $this->stripHtml($row->latest_calling_remark ?? 'N/A');
                    $callingAuthor = $this->stripHtml($row->calling_added_by_name ?? '');

                    if ($callingRemarks !== 'N/A' && $callingAuthor !== 'N/A' && $callingAuthor !== '') {
                        $callingRemarks .= ' (Added by ' . $callingAuthor . ')';
                    } elseif ($callingRemarks === 'N/A' && $callingAuthor !== 'N/A' && $callingAuthor !== '') {
                        $callingRemarks = 'Added by ' . $callingAuthor;
                    }

                    $callingAddedBy = ($callingAuthor !== 'N/A' && $callingAuthor !== '') ? $callingAuthor : 'N/A';

                    $regularComment = $this->stripHtml(
                        $row->latest_regular_comment
                        ?? (!empty($row->remarks) ? $row->remarks : 'N/A')
                    );

                    $assignedDealerCode = $row->assigned_company_code
                        ?? $row->assigned_company_code_id
                        ?? 'N/A';

                    fputcsv($handle, [
                        $sr++,
                        $row->id,
                        $row->lead_source_type ?? 'N/A',
                        $sourceCode,
                        $sourceName,
                        $row->customer_name,
                        $row->phone_number,
                        $row->estimated_construction_area ?? 'N/A',
                        $row->cement_brand ?? 'N/A',
                        $dealVolume,
                        $conversionTonnage,
                        $row->expected_purchase_date,
                        $row->consumer_finance,
                        $row->pin_code,
                        $row->district,
                        $row->taluka,
                        $row->state,
                        $row->address,
                        $row->assigned_name,
                        $this->resolveRole($row->assigned_role),
                        $row->assigned_zone ?? 'N/A',
                        $row->client_interest,
                        $callingRemarks,
                        $callingAddedBy,
                        $regularComment,
                        $this->stripHtml($latestActivity),
                        $row->created_by_name,
                        $this->resolveRole($row->created_by_role),
                        $row->created_by_name,
                        $row->created_by_phone,
                        $row->updated_by_name,
                        $row->created_at,
                        $row->latest_activity_date,
                        $row->lead_status,
                        $assignedDealerCode,
                        $row->assigned_company_name ?? 'N/A',
                        $row->assigned_company_phone ?? 'N/A',
                        $row->assigned_company_district ?? 'N/A',
                        $row->calling_status ?? 'N/A',
                        $row->call_status ?? 'N/A',
                    ]);
                }

                if ($this->progressCallback) {
                    call_user_func($this->progressCallback, count($rows));
                }
            });
    }

    private function formatLatestActivity($row): string
    {
        switch ($row->latest_activity_type) {
            case 'lead_created':
                return 'Lead Created';

            case 'visit_created':
                return 'Visit Created';

            case 'comment_added':
                return $row->latest_regular_comment ?? 'Comment Added';

            case 'calling_comment':
                return $row->latest_calling_remark ?? 'Calling Comment Added';

            case 'requirement_added':
                return 'Requirement Added';

            case 'lead_status_updated':
                return $row->latest_activity_description ?? 'Status Updated';

            default:
                return 'N/A';
        }
    }

    private function stripHtml(?string $text): string
    {
        if (empty($text)) {
            return 'N/A';
        }
        // Decode HTML entities, strip tags, collapse whitespace
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        $text = strip_tags($text);
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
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
