<?php

namespace App\Services\Lead;

use App\Models\Leads\LeadModules;
use Illuminate\Support\Facades\DB;
use App\Repositories\KPI\kpi;
use Exception;
use App\Services\Users\Visit_Schedule;
use App\Services\Lead\LeadImageServices;
use App\Services\Lead\LeadLogService;
use App\Traits\UserHierarchy;
use App\Services\Location\VisitLocationService;
use App\Models\Leads\LeadComment;

class LeadService
{
    public function index()
    {
        $filters = request()->post('filter');
        $view = request()->get('view');

        if ($view === 'kpi') {
            return [
                'status' => 'success',
                'message' => 'lead fetch successfully.',
                'data' => [],
                'meta' => [],
                'kpi' => (new kpi)->leads(),
            ];
        }

        // ── Latest Visit ─────────────────────────────────────────────
        $latestVisit = DB::table('visit_schedules as vs')
            ->select([
                'vs.reference_id',
                DB::raw('MAX(vs.id) as latest_visit_id'),
            ])
            ->where('vs.reference_type', 'lead')
            ->groupBy('vs.reference_id');

        // ── Latest Requirement (VISIT) ───────────────────────────────
        $latestReqVisit = DB::table('requirement_bucket as rb')
            ->select([
                'rb.source_id',
                DB::raw('MAX(rb.id) as latest_req_id'),
            ])
            ->where('rb.source_type', 'visit')
            ->groupBy('rb.source_id');

        // ── Latest Requirement (LEAD) ────────────────────────────────
        $latestReqLead = DB::table('requirement_bucket as rb')
            ->select([
                'rb.source_id',
                DB::raw('MAX(rb.id) as latest_req_id'),
            ])
            ->where('rb.source_type', 'lead')
            ->groupBy('rb.source_id');

        // ── Main Query ───────────────────────────────────────────────
        $query = DB::table('leads')

            ->leftJoin('users as u', 'leads.agent_id', '=', 'u.id')

            ->leftJoinSub($latestVisit, 'lv', function ($join) {
                $join->on('lv.reference_id', '=', 'leads.id');
            })

            ->leftJoin('visit_schedules as vs', 'vs.id', '=', 'lv.latest_visit_id')

            // Latest requirement from visit
            ->leftJoinSub($latestReqVisit, 'lrv', function ($join) {
                $join->on('lrv.source_id', '=', 'lv.latest_visit_id');
            })

            // Latest requirement from lead
            ->leftJoinSub($latestReqLead, 'lrl', function ($join) {
                $join->on('lrl.source_id', '=', 'leads.id');
            })

            // Join requirement using COALESCE
            ->leftJoin('requirement_bucket as rb', function ($join) {
                $join->on('rb.id', '=', DB::raw('COALESCE(lrv.latest_req_id, lrl.latest_req_id)'));
            })

            ->leftJoin('companies as c', 'c.id', '=', 'leads.assign_dealer')
            ->leftJoin('companies as rc', 'rc.id', '=', 'rb.assign_dealer')

            ->select([
                'leads.*',

                'u.user_name as responsive_person_name',
                'u.email as responsive_person_email',

                // TOTAL VISITS
                DB::raw("(
                    SELECT COUNT(*)
                    FROM visit_schedules vs2
                    WHERE vs2.reference_id = leads.id
                    AND vs2.reference_type = 'lead'
                ) as total_visits"),

                // TOTAL REQUIREMENTS (visit + lead)
                DB::raw("(
                    SELECT COUNT(*)
                    FROM requirement_bucket rb2
                    WHERE 
                    (
                        (rb2.source_type = 'visit' AND rb2.source_id IN (
                            SELECT vs3.id
                            FROM visit_schedules vs3
                            WHERE vs3.reference_id = leads.id
                            AND vs3.reference_type = 'lead'
                        ))
                        OR
                        (rb2.source_type = 'lead' AND rb2.source_id = leads.id)
                    )
                ) as total_requirements"),

                // PENDING
                DB::raw("(
                    SELECT COUNT(*)
                    FROM requirement_bucket rb2
                    WHERE rb2.status = 'pending'
                    AND (
                        (rb2.source_type = 'visit' AND rb2.source_id IN (
                            SELECT vs3.id
                            FROM visit_schedules vs3
                            WHERE vs3.reference_id = leads.id
                            AND vs3.reference_type = 'lead'
                        ))
                        OR
                        (rb2.source_type = 'lead' AND rb2.source_id = leads.id)
                    )
                ) as pending_requirements"),

                // SALE
                DB::raw("(
                    SELECT COUNT(*)
                    FROM requirement_bucket rb2
                    WHERE rb2.status = 'sale'
                    AND (
                        (rb2.source_type = 'visit' AND rb2.source_id IN (
                            SELECT vs3.id
                            FROM visit_schedules vs3
                            WHERE vs3.reference_id = leads.id
                            AND vs3.reference_type = 'lead'
                        ))
                        OR
                        (rb2.source_type = 'lead' AND rb2.source_id = leads.id)
                    )
                ) as sale_requirements"),

                // SOLD
                DB::raw("(
                    SELECT COUNT(*)
                    FROM requirement_bucket rb2
                    WHERE rb2.status = 'sold'
                    AND (
                        (rb2.source_type = 'visit' AND rb2.source_id IN (
                            SELECT vs3.id
                            FROM visit_schedules vs3
                            WHERE vs3.reference_id = leads.id
                            AND vs3.reference_type = 'lead'
                        ))
                        OR
                        (rb2.source_type = 'lead' AND rb2.source_id = leads.id)
                    )
                ) as sold_requirements"),

                // CANCELLED
                DB::raw("(
                    SELECT COUNT(*)
                    FROM requirement_bucket rb2
                    WHERE rb2.status = 'cancelled'
                    AND (
                        (rb2.source_type = 'visit' AND rb2.source_id IN (
                            SELECT vs3.id
                            FROM visit_schedules vs3
                            WHERE vs3.reference_id = leads.id
                            AND vs3.reference_type = 'lead'
                        ))
                        OR
                        (rb2.source_type = 'lead' AND rb2.source_id = leads.id)
                    )
                ) as cancelled_requirements"),

                // Current Visit
                'lv.latest_visit_id as current_visit_id',
                'vs.visit_type as current_visit_type',
                'vs.followup_date_from as current_visit_date',
                'vs.time as current_visit_time',

                // Current Requirement
                DB::raw('COALESCE(lrv.latest_req_id, lrl.latest_req_id) as current_requirement_id'),

                'rb.quantity as requirement_quantity',
                'rb.quantity_type as requirement_quantity_type',

                DB::raw("COALESCE(c.owner_name, rc.owner_name) as assigned_dealer_name"),
                DB::raw("COALESCE(c.phone, rc.phone) as assigned_dealer_phone"),

                // CALLING STATUS
                // pending   = no calling record exists for this lead
                // upcoming  = a calling record exists AND a future followup_date exists
                // done      = calling record exists but no future followup_date
                DB::raw("
                    CASE
                        WHEN NOT EXISTS (
                            SELECT 1 FROM lead_comments lc_cs
                            WHERE lc_cs.source_id = leads.id
                              AND lc_cs.source_type = 'calling'
                              AND lc_cs.parent_id IS NULL
                        ) THEN 'pending'
                        WHEN EXISTS (
                            SELECT 1 FROM lead_comments lc_cs
                            WHERE lc_cs.source_id = leads.id
                              AND lc_cs.source_type = 'calling'
                              AND lc_cs.followup_date IS NOT NULL
                              AND lc_cs.followup_date >= CURDATE()
                        ) THEN 'upcoming'
                        ELSE 'done'
                    END as calling_status
                "),
            ]);

            $loginUser = auth()->user();
            if ($loginUser->role_id != 5) {
                $query = UserHierarchy::applyUserScope(
                    $query,
                    'u'
                );
            }
        // ── Filters ─────────────────────────────────────────────
        if (!empty($filters['leadId'])) {
            $query->where('leads.id', $filters['leadId']);
        }

        if (!empty($filters['customerName'])) {
            $query->where('leads.customer_name', 'like', '%' . $filters['customerName'] . '%');
        }

        if (!empty($filters['phoneNumber'])) {
            $query->where('leads.phone_number', 'like', '%' . $filters['phoneNumber'] . '%');
        }

        if (!empty($filters['email'])) {
            $query->where('leads.email', 'like', '%' . $filters['email'] . '%');
        }

        if (!empty($filters['status'])) {
            $query->where('leads.lead_status', $filters['status']);
        }

        if (!empty($filters['call_status']) && in_array($filters['call_status'], ['pending', 'converted', 'rejected'], true)) {
            $query->where('leads.call_status', $filters['call_status']);
        }

        if (!empty($filters['state'])) {
            $query->where('leads.state', 'like', '%' . $filters['state'] . '%');
        }

        if (!empty($filters['zone'])) {
            $query->where('u.zone', $filters['zone']);
        }

        if (!empty($filters['client_interest'])) {
            $query->where('leads.client_interest', $filters['client_interest']);
        }

        if (!empty($filters['agent_id'])) {
            $query->where('leads.agent_id', $filters['agent_id']);
        }

        if (!empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to'])) {
            $query->whereBetween('leads.created_at', [
                $filters['dateRange']['from'] . ' 00:00:00',
                $filters['dateRange']['to'] . ' 23:59:59',
            ]);
        }

        if (!empty($filters['calling_status']) && in_array($filters['calling_status'], ['pending', 'done', 'upcoming'], true)) {
            $telecallerId = $filters['telecaller_id'] ?? null;

            // Sub-query: any calling record exists for this lead
            $hasCall = function ($q) use ($telecallerId) {
                $q->select(DB::raw(1))
                    ->from('lead_comments as cc')
                    ->whereColumn('cc.source_id', 'leads.id')
                    ->where('cc.source_type', 'calling')
                    ->whereNull('cc.parent_id');

                if (!empty($telecallerId)) {
                    $q->where('cc.added_by', $telecallerId);
                }
            };

            // Sub-query: a future followup_date exists for this lead
            $hasFutureFollowup = function ($q) use ($telecallerId) {
                $q->select(DB::raw(1))
                    ->from('lead_comments as cc')
                    ->whereColumn('cc.source_id', 'leads.id')
                    ->where('cc.source_type', 'calling')
                    ->whereNotNull('cc.followup_date')
                    ->whereRaw('cc.followup_date >= CURDATE()');

                if (!empty($telecallerId)) {
                    $q->where('cc.added_by', $telecallerId);
                }
            };

            if ($filters['calling_status'] === 'pending') {
                // No call at all
                $query->whereNotExists($hasCall);
            } elseif ($filters['calling_status'] === 'upcoming') {
                // Has call AND has a future follow-up
                $query->whereExists($hasCall)
                      ->whereExists($hasFutureFollowup);
            } else {
                // done: has call but NO future follow-up
                $query->whereExists($hasCall)
                      ->whereNotExists($hasFutureFollowup);
            }
        }

        // ── Pagination ──────────────────────────────────────────
        $limit = (int) (request()->get('limit') ?? 10);
        $page = (int) (request()->get('page') ?? 1);

        $total = (clone $query)->count();

        $results = $query
            ->orderBy('leads.id', 'desc')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        return [
            'status' => 'success',
            'message' => 'lead fetch successfully.',
            'data' => $results,
            'meta' => [
                'total' => $total,
                'active_page' => $page,
                'limit' => $limit,
                'pages' => (int) ceil($total / $limit),
            ],
        ];
    }

    // public function lead_list()
    // {
    //     $status = request()->get("status");

    //     $filters = request()->post("filter");
    //     $view = request()->get('view') ?? null;
    //     if ($view === 'kpi') {
    //         return [
    //             'status' => 'success',
    //             'message' => 'lead fetch successfully.',
    //             'data' => [],
    //             'meta' => [],
    //             'kpi' => (new kpi)->leads(),
    //         ];
    //     }

    //     $cleanFilters = array_filter([
    //         'leads.id' => $filters['leadId'] ?? null,
    //         'leads.customer_name' => $filters['customerName'] ?? null,
    //         'leads.phone_number' => $filters['phoneNumber'] ?? null,
    //         'leads.email' => $filters['email'] ?? null,
    //         'leads.created_at' => !empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to']) ? ["between" => [$filters['dateRange']['from'], $filters['dateRange']['to']],] : null,
    //     ], function ($value) {
    //         if ($value === null || $value === '') {
    //             return false;
    //         }
    //         if (is_array($value) && isset($value['like']) && empty($value['like'])) {
    //             return false;
    //         }
    //         return true;
    //     });

    //     try {
    //         $lead_table = (new \App\Services\Global_Service\table())->getTableData(
    //             [
    //                 "table" => "leads",
    //                 "select" => ["leads.*", "users.user_name as responsive_person_name", "users.email as responsive_person_email"],
    //                 'joins' => [
    //                     [
    //                         'type' => 'left',
    //                         'table' => 'users',
    //                         'on' => ['leads.agent_id', '=', 'users.id']
    //                     ]
    //                 ],
    //                 "filters" => $cleanFilters,
    //                 'custom_query' => function ($query) use ($status, $filters) {
    //                     if ($status !== "all" && !is_null($status)) {
    //                         $query->where('leads.lead_status', $status);
    //                     }
    //                     if (empty($filters['agent_id'])) {
    //                         $query->where('leads.agent_id', auth()->id());
    //                     }
    //                     return $query;
    //                 }
    //             ]
    //         );
    //         return [
    //             "status" => "success",
    //             "message" => "Lead record fetch successfully.",
    //             "data" => $lead_table["data"] ?? [],
    //             "meta" => $lead_table["meta"] ?? [],
    //         ];
    //     } catch (Exception $e) {
    //         throw $e;
    //     }
    // }


    public function lead_list()
    {
        $status = request()->get("status");
        $filters = request()->post("filter");
        $view = request()->get('view') ?? null;

        if ($view === 'kpi') {
            return [
                'status' => 'success',
                'message' => 'lead fetch successfully.',
                'data' => [],
                'meta' => [],
                'kpi' => (new kpi)->leads(),
            ];
        }

        $search = $filters['search'] ?? null;

        $cleanFilters = array_filter([
            'leads.id' => $filters['leadId'] ?? null,

            //  changed to LIKE
            'leads.customer_name' => !empty($filters['customerName'])
                ? ['like' => $filters['customerName']]
                : null,

            'leads.phone_number' => !empty($filters['phoneNumber'])
                ? ['like' => $filters['phoneNumber']]
                : null,

            'leads.email' => !empty($filters['email'])
                ? ['like' => $filters['email']]
                : null,

            'leads.created_at' => !empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to'])
                ? ["between" => [$filters['dateRange']['from'], $filters['dateRange']['to']]]
                : null,

        ], function ($value) {
            if ($value === null || $value === '') {
                return false;
            }
            if (is_array($value) && isset($value['like']) && empty($value['like'])) {
                return false;
            }
            return true;
        });

        try {
            $lead_table = (new \App\Services\Global_Service\table())->getTableData(
                [
                    "table" => "leads",
                    "select" => [
                        "leads.*",
                        "users.user_name as responsive_person_name",
                        "users.email as responsive_person_email"
                    ],
                    'joins' => [
                        [
                            'type' => 'left',
                            'table' => 'users',
                            'on' => ['leads.agent_id', '=', 'users.id']
                        ]
                    ],
                    "filters" => $cleanFilters,

                    'custom_query' => function ($query) use ($status, $filters, $search) {

                        // status filter
                        if ($status !== "all" && !is_null($status)) {
                            $query->where('leads.lead_status', $status);
                        }

                        //  agent filter
                        if (empty($filters['agent_id'])) {
                            $query->where('leads.agent_id', auth()->id());
                        }

                        //  GLOBAL SEARCH (this fixes your "on" → "Onee" issue)
                        if (!empty($search)) {
                            $query->where(function ($q) use ($search) {
                                $q->where('leads.customer_name', 'like', "%{$search}%")
                                    ->orWhere('leads.email', 'like', "%{$search}%")
                                    ->orWhere('leads.pin_code', 'like', "%{$search}%")
                                    ->orWhere('leads.address', 'like', "%{$search}%")
                                    ->orWhere('leads.phone_number', 'like', "%{$search}%")
                                    ->orWhere('leads.id', 'like', "%{$search}%")
                                    ->orWhere('users.user_name', 'like', "%{$search}%"); //  join search
                            });
                        }

                        return $query;
                    }
                ]
            );

            return [
                "status" => "success",
                "message" => "Lead record fetch successfully.",
                "data" => $lead_table["data"] ?? [],
                "meta" => $lead_table["meta"] ?? [],
            ];
        } catch (Exception $e) {
            throw $e;
        }
    }
    public function getLeadHistory($leadId, $request)
    {
        $limit = $request['limit'] ?? 2;
        $page = $request['page'] ?? 1;
        $offset = ($page - 1) * $limit;
        $fetchLimit = $limit + 1;

        $type = $request['type'] ?? 'all';
        $fromDate = $request['from_date'] ?? null;
        $toDate = $request['to_date'] ?? null;


        /* ================= REQUIREMENT ONLY ================= */
        if ($type === 'requirement') {

            $status = $request['status'] ?? null;

            $visitIds = DB::table('visit_schedules')
                ->where('reference_type', 'lead')
                ->where('reference_id', $leadId)
                ->pluck('id')
                ->toArray();

            // if (empty($visitIds)) {
            //     return [
            //         'data' => [],
            //         'has_more' => false
            //     ];
            // }

            $query = DB::table('requirement_bucket')
                ->leftJoin('companies', 'requirement_bucket.assign_dealer', '=', 'companies.id')
                ->leftJoin('users', 'users.id', '=', 'requirement_bucket.created_by')
                ->leftJoin('usr_roles', 'usr_roles.id', '=', 'users.role_id')
                ->where(function ($q) use ($visitIds, $leadId) {
                    $q->where(function ($sub) use ($visitIds) {
                        $sub->where('requirement_bucket.source_type', 'visit')
                            ->whereIn('requirement_bucket.source_id', $visitIds);
                    })
                        ->orWhere(function ($sub) use ($leadId) {
                            $sub->where('requirement_bucket.source_type', 'lead')
                                ->where('requirement_bucket.source_id', $leadId);
                        });
                });

            // 🔹 DATE FILTER
            if (!empty($fromDate) && !empty($toDate)) {
                $query->whereBetween('requirement_bucket.created_at', [
                    $fromDate . ' 00:00:00',
                    $toDate . ' 23:59:59'
                ]);
            } elseif (!empty($fromDate)) {
                $query->whereDate('requirement_bucket.created_at', '>=', $fromDate);
            } elseif (!empty($toDate)) {
                $query->whereDate('requirement_bucket.created_at', '<=', $toDate);
            }

            if (!empty($status)) {
                $query->where('requirement_bucket.status', $status);
            }

            $requirements = $query
                ->orderByDesc('requirement_bucket.created_at')
                ->offset($offset)
                ->limit($fetchLimit)
                ->select(
                    'requirement_bucket.id',
                    'requirement_bucket.source_type',
                    'requirement_bucket.source_id as visit_id',
                    'requirement_bucket.quantity',
                    'requirement_bucket.quantity_type',
                    'requirement_bucket.status',
                    'requirement_bucket.created_at',
                    'companies.owner_name as assign_dealer_name',
                    'companies.email as assign_dealer_email',
                    'companies.phone as assign_dealer_phone',
                    'users.id as user_id',
                    'users.user_name',
                    'users.role_id',
                    'usr_roles.role_name'
                )
                ->get();

            $hasMore = $requirements->count() > $limit;
            $requirements = $requirements->take($limit)->values();

            $history = [];

            foreach ($requirements as $req) {
                $history[] = [
                    'type' => 'requirement',
                    'created_at' => $req->created_at,
                    'user' => $this->historyActor($req),
                    'data' => $req
                ];
            }

            return [
                'data' => $history,
                'has_more' => $hasMore
            ];
        }

        /* ================= GET LOGS ================= */
        $logsQuery = DB::table('lead_logs')
            ->leftJoin('users', 'users.id', '=', 'lead_logs.user_id')
            ->leftJoin('usr_roles', 'usr_roles.id', '=', 'users.role_id')
            ->where('lead_logs.lead_id', $leadId)
            ->select(
                'lead_logs.id',
                'lead_logs.lead_id',
                'lead_logs.type',
                'lead_logs.reference_id',
                'lead_logs.user_id',
                'lead_logs.description',
                'lead_logs.created_at',
                'users.user_name',
                'users.role_id',
                'usr_roles.role_name'
            );

        if ($type === 'visit') {
            $logsQuery->where('lead_logs.type', 'visit_created');
        }

        if ($type === 'Re-Visit') {
            $logsQuery->where('lead_logs.type', 'visit_created');
        }

        if ($type === 'comment') {
            $logsQuery->where('lead_logs.type', 'comment_added');
        }

        if ($type === 'calling_comment') {
            $logsQuery->where('lead_logs.type', 'calling_comment');
        }

        if ($type === 'requirement') {
            $logsQuery->where('lead_logs.type', 'requirement_added');
        }

        // 🔹 DATE FILTER
        if (!empty($fromDate) && !empty($toDate)) {
            $logsQuery->whereBetween('lead_logs.created_at', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        } elseif (!empty($fromDate)) {
            $logsQuery->whereDate('lead_logs.created_at', '>=', $fromDate);
        } elseif (!empty($toDate)) {
            $logsQuery->whereDate('lead_logs.created_at', '<=', $toDate);
        }

        $logs = $logsQuery
            ->orderByDesc('lead_logs.created_at')
            ->offset($offset)
            ->limit($fetchLimit)
            ->get();

        $hasMore = $logs->count() > $limit;
        $logs = $logs->take($limit)->values();

        /* ================= COLLECT IDS ================= */
        $visitIds = [];
        $commentIds = [];
        $requirementIds = []; // 👈 ADDED

        foreach ($logs as $log) {
            if ($log->type === 'visit_created') {
                $visitIds[] = $log->reference_id;
            }
            if ($log->type === 'comment_added' || $log->type === 'calling_comment') {
                $commentIds[] = $log->reference_id;
            }
            if ($log->type === 'requirement_added') { // 👈 ADDED
                $requirementIds[] = $log->reference_id;
            }
        }

        /* ================= VISIT NUMBER ================= */
        $visitsWithNumber = collect();

        if (!empty($visitIds)) {
            $visitsWithNumber = DB::table('visit_schedules as v1')
                ->select(
                    'v1.id',
                    DB::raw('(
            SELECT COUNT(*)
            FROM visit_schedules v2
            WHERE v2.reference_type = "lead"
            AND v2.reference_id = ' . $leadId . '
            AND v2.created_at <= v1.created_at
        ) as visit_number')
                )
                ->where('v1.reference_type', 'lead')
                ->where('v1.reference_id', $leadId)
                ->get()
                ->keyBy('id');
        }

        /* ================= FETCH VISITS ================= */
        $visits = collect();

        if (!empty($visitIds)) {
            $visitsQuery = DB::table('visit_schedules')
                ->leftJoin('users', 'visit_schedules.user_id', '=', 'users.id')
                ->whereIn('visit_schedules.id', $visitIds);

            if (!empty($type) && in_array($type, ['Re-Visit', 'visit'])) {
                $visitsQuery->where('visit_schedules.visit_type', $type);
            }

            $visits = $visitsQuery->select(
                'visit_schedules.id',
                'visit_schedules.reference_type',
                'visit_schedules.visit_type',
                'visit_schedules.location',
                'visit_schedules.followup_date_from',
                'visit_schedules.time',
                'visit_schedules.priority',
                'users.user_name as assigned_to'
            )
                ->get()
                ->keyBy('id');
        }

        /* ================= VISIT REQUIREMENTS ================= */
        $visitRequirements = collect();

        if (!empty($visitIds)) {
            $visitRequirements = DB::table('requirement_bucket')
                ->leftJoin('companies', 'requirement_bucket.assign_dealer', '=', 'companies.id')
                ->where('requirement_bucket.source_type', 'visit')
                ->whereIn('requirement_bucket.source_id', $visitIds)
                ->select(
                    'requirement_bucket.id',
                    'requirement_bucket.source_id',
                    'requirement_bucket.quantity',
                    'requirement_bucket.quantity_type',
                    'requirement_bucket.status',
                    'companies.owner_name as assign_dealer_name',
                    'companies.email as assign_dealer_email',
                    'companies.phone as assign_dealer_phone'
                )
                ->get()
                ->groupBy('source_id');
        }

        /* ================= DIRECT REQUIREMENTS (from logs) ================= */
        $directRequirements = collect(); // 👈 ADDED

        if (!empty($requirementIds)) {
            $directRequirements = DB::table('requirement_bucket')
                ->leftJoin('companies', 'requirement_bucket.assign_dealer', '=', 'companies.id')
                ->whereIn('requirement_bucket.id', $requirementIds)
                ->select(
                    'requirement_bucket.id',
                    'requirement_bucket.source_type',
                    'requirement_bucket.source_id',
                    'requirement_bucket.quantity',
                    'requirement_bucket.quantity_type',
                    'requirement_bucket.status',
                    'requirement_bucket.created_at',
                    'companies.owner_name as assign_dealer_name',
                    'companies.email as assign_dealer_email',
                    'companies.phone as assign_dealer_phone'
                )
                ->get()
                ->keyBy('id');
        }

        /* ================= VISIT COMMENTS ================= */
        $visitComments = collect();
        $visitReplies = collect();

        if (!empty($visitIds)) {

            $visitComments = DB::table('lead_comments')
                ->leftJoin('users', 'lead_comments.added_by', '=', 'users.id')
                ->leftJoin('usr_roles', 'usr_roles.id', '=', 'users.role_id')
                ->where('lead_comments.source_type', 'visit')
                ->whereIn('lead_comments.source_id', $visitIds)
                ->whereNull('lead_comments.parent_id')
                ->select(
                    'lead_comments.id',
                    'lead_comments.source_id',
                    'lead_comments.comment',
                    'lead_comments.created_at',
                    'users.id as added_by_id',
                    'users.user_name as added_by_name',
                    'users.role_id as added_by_role_id',
                    'usr_roles.role_name as added_by_role_name'
                )
                ->get();

            $visitCommentIds = $visitComments->pluck('id');

            $visitReplies = DB::table('lead_comments')
                ->leftJoin('users', 'lead_comments.added_by', '=', 'users.id')
                ->leftJoin('usr_roles', 'usr_roles.id', '=', 'users.role_id')
                ->whereIn('lead_comments.parent_id', $visitCommentIds)
                ->select(
                    'lead_comments.id',
                    'lead_comments.parent_id',
                    'lead_comments.comment',
                    'lead_comments.created_at',
                    'users.id as added_by_id',
                    'users.user_name as added_by_name',
                    'users.role_id as added_by_role_id',
                    'usr_roles.role_name as added_by_role_name'
                )
                ->orderByDesc('lead_comments.created_at')
                ->get()
                ->groupBy('parent_id');

            $visitComments = $visitComments->groupBy('source_id');

            foreach ($visitComments as $vId => $comments) {
                foreach ($comments as $comment) {
                    $comment->replies = collect($visitReplies[$comment->id] ?? [])
                        ->take(3)
                        ->values();
                }
            }
        }

        /* ================= COMMENTS ================= */
        $comments = collect();
        $replies = collect();

        if (!empty($commentIds)) {

            $comments = DB::table('lead_comments')
                ->leftJoin('users', 'lead_comments.added_by', '=', 'users.id')
                ->leftJoin('usr_roles', 'usr_roles.id', '=', 'users.role_id')
                ->whereIn('lead_comments.id', $commentIds)
                ->select(
                    'lead_comments.id',
                    'lead_comments.comment',
                    'lead_comments.followup_date',
                    'lead_comments.followup_time',
                    'lead_comments.created_at',
                    'users.id as added_by_id',
                    'users.user_name as added_by_name',
                    'users.role_id as added_by_role_id',
                    'usr_roles.role_name as added_by_role_name'
                )
                ->get()
                ->keyBy('id');

            $replies = DB::table('lead_comments')
                ->leftJoin('users', 'lead_comments.added_by', '=', 'users.id')
                ->leftJoin('usr_roles', 'usr_roles.id', '=', 'users.role_id')
                ->whereIn('lead_comments.parent_id', $commentIds)
                ->select(
                    'lead_comments.id',
                    'lead_comments.parent_id',
                    'lead_comments.comment',
                    'lead_comments.created_at',
                    'users.id as added_by_id',
                    'users.user_name as added_by_name',
                    'users.role_id as added_by_role_id',
                    'usr_roles.role_name as added_by_role_name'
                )
                ->orderByDesc('lead_comments.created_at')
                ->get()
                ->groupBy('parent_id');
        }

        /* ================= FINAL BUILD ================= */
        $history = [];

        foreach ($logs as $log) {

            if ($log->type === 'visit_created') {
                $visit = $visits[$log->reference_id] ?? null;

                if ($visit) {

                    $requirements = $visitRequirements[$visit->id] ?? [];

                    // 🔥 REQUIREMENT FILTER
                    if ($type === 'requirement' && empty($requirements)) {
                        continue;
                    }

                    $history[] = [
                        'type' => 'visit',
                        'created_at' => $log->created_at,
                        'user' => $this->historyActor($log),
                        'data' => [
                            'visit' => $visit,
                            'visit_number' => $visitsWithNumber[$visit->id]->visit_number ?? null,
                            'requirements' => $requirements,
                            'comments' => collect($visitComments[$visit->id] ?? [])->take(3)->values(),
                        ]
                    ];
                }
            }

            if ($log->type === 'comment_added' && $type !== 'requirement') {
                $comment = $comments[$log->reference_id] ?? null;

                if ($comment) {
                    $history[] = [
                        'type' => 'comment',
                        'created_at' => $log->created_at,
                        'user' => $this->historyActor($log),
                        'data' => [
                            'comment' => $comment,
                            'replies' => collect($replies[$comment->id] ?? [])->take(3)->values()
                        ]
                    ];
                }
            }

            if ($log->type === 'calling_comment' && $type !== 'requirement') {
                $comment = $comments[$log->reference_id] ?? null;

                if ($comment) {
                    $history[] = [
                        'type' => 'calling_comment',
                        'created_at' => $log->created_at,
                        'user' => $this->historyActor($log),
                        'data' => [
                            'comment' => $comment,
                            'replies' => collect($replies[$comment->id] ?? [])->take(3)->values()
                        ]
                    ];
                }
            }

            // 👈 ADDED: requirement_added log handling
            if ($log->type === 'requirement_added') {
                $requirement = $directRequirements[$log->reference_id] ?? null;

                if ($requirement) {
                    $history[] = [
                        'type' => 'requirement',
                        'created_at' => $log->created_at,
                        'user' => $this->historyActor($log),
                        'data' => $requirement
                    ];
                }
            }

            if ($type === 'all') {
                if ($log->type === 'lead_created') {
                    $history[] = [
                        'type' => 'lead_created',
                        'created_at' => $log->created_at,
                        'user' => $this->historyActor($log),
                        'data' => [
                            'message' => 'Lead created'
                        ]
                    ];
                }

                if ($log->type === 'lead_status_updated') {
                    $history[] = [
                        'type' => 'lead_status_updated',
                        'created_at' => $log->created_at,
                        'user' => $this->historyActor($log),
                        'data' => [
                            'description' => $log->description
                        ]
                    ];
                }
            }
        }

        return [
            'data' => $history,
            'has_more' => $hasMore,
        ];
    }
    public function getLeadappHistory($leadId, $request)
    {
        $limit = $request['limit'] ?? 2;
        $page = $request['page'] ?? 1;
        $offset = ($page - 1) * $limit;
        $fetchLimit = $limit + 1;

        $type = $request['type'] ?? 'all';
        $fromDate = $request['from_date'] ?? null;
        $toDate = $request['to_date'] ?? null;


        /* ================= REQUIREMENT ONLY ================= */
        if ($type === 'requirement') {

            $status = $request['status'] ?? null;

            $visitIds = DB::table('visit_schedules')
                ->where('reference_type', 'lead')
                ->where('reference_id', $leadId)
                ->pluck('id')
                ->toArray();

            // if (empty($visitIds)) {
            //     return [
            //         'data' => [],
            //         'has_more' => false
            //     ];
            // }

            $query = DB::table('requirement_bucket')
                ->leftJoin('companies', 'requirement_bucket.assign_dealer', '=', 'companies.id')
                ->leftJoin('users', 'users.id', '=', 'requirement_bucket.created_by')
                ->leftJoin('usr_roles', 'usr_roles.id', '=', 'users.role_id')
                ->where(function ($q) use ($visitIds, $leadId) {
                    $q->where(function ($sub) use ($visitIds) {
                        $sub->where('requirement_bucket.source_type', 'visit')
                            ->whereIn('requirement_bucket.source_id', $visitIds);
                    })
                        ->orWhere(function ($sub) use ($leadId) {
                            $sub->where('requirement_bucket.source_type', 'lead')
                                ->where('requirement_bucket.source_id', $leadId);
                        });
                });

            // 🔹 DATE FILTER
            if (!empty($fromDate) && !empty($toDate)) {
                $query->whereBetween('requirement_bucket.created_at', [
                    $fromDate . ' 00:00:00',
                    $toDate . ' 23:59:59'
                ]);
            } elseif (!empty($fromDate)) {
                $query->whereDate('requirement_bucket.created_at', '>=', $fromDate);
            } elseif (!empty($toDate)) {
                $query->whereDate('requirement_bucket.created_at', '<=', $toDate);
            }

            if (!empty($status)) {
                $query->where('requirement_bucket.status', $status);
            }

            $requirements = $query
                ->orderByDesc('requirement_bucket.created_at')
                ->offset($offset)
                ->limit($fetchLimit)
                ->select(
                    'requirement_bucket.id',
                    'requirement_bucket.source_type',
                    'requirement_bucket.source_id as visit_id',
                    'requirement_bucket.quantity',
                    'requirement_bucket.quantity_type',
                    'requirement_bucket.status',
                    'requirement_bucket.created_at',
                    'companies.owner_name as assign_dealer_name',
                    'companies.email as assign_dealer_email',
                    'companies.phone as assign_dealer_phone',
                    'users.id as user_id',
                    'users.user_name',
                    'users.role_id',
                    'usr_roles.role_name'
                )
                ->get();

            $hasMore = $requirements->count() > $limit;
            $requirements = $requirements->take($limit)->values();

            $history = [];

            foreach ($requirements as $req) {
                $history[] = [
                    'type' => 'requirement',
                    'created_at' => $req->created_at,
                    'user' => $this->historyActor($req),
                    'data' => $req
                ];
            }

            return [
                'data' => $history,
                'has_more' => $hasMore
            ];
        }

        /* ================= GET LOGS ================= */
        $logsQuery = DB::table('lead_logs')
            ->leftJoin('users', 'users.id', '=', 'lead_logs.user_id')
            ->leftJoin('usr_roles', 'usr_roles.id', '=', 'users.role_id')
            ->where('lead_logs.lead_id', $leadId)
            ->select(
                'lead_logs.id',
                'lead_logs.lead_id',
                'lead_logs.type',
                'lead_logs.reference_id',
                'lead_logs.user_id',
                'lead_logs.description',
                'lead_logs.created_at',
                'users.user_name',
                'users.role_id',
                'usr_roles.role_name'
            );

        if ($type === 'visit') {
            $logsQuery->where('lead_logs.type', 'visit_created');
        }

        if ($type === 'Re-Visit') {
            $logsQuery->where('lead_logs.type', 'visit_created');
        }

        if ($type === 'comment') {
            $logsQuery->where('lead_logs.type', 'comment_added');
        }

        if ($type === 'calling_comment') {
            $logsQuery->where('lead_logs.type', 'calling_comment');
        }

        if ($type === 'requirement') {
            $logsQuery->where('lead_logs.type', 'requirement_added');
        }

        // 🔹 DATE FILTER
        if (!empty($fromDate) && !empty($toDate)) {
            $logsQuery->whereBetween('lead_logs.created_at', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        } elseif (!empty($fromDate)) {
            $logsQuery->whereDate('lead_logs.created_at', '>=', $fromDate);
        } elseif (!empty($toDate)) {
            $logsQuery->whereDate('lead_logs.created_at', '<=', $toDate);
        }

        $logs = $logsQuery
            ->orderByDesc('lead_logs.created_at')
            ->offset($offset)
            ->limit($fetchLimit)
            ->get();

        $hasMore = $logs->count() > $limit;
        $logs = $logs->take($limit)->values();

        /* ================= COLLECT IDS ================= */
        $visitIds = [];
        $commentIds = [];
        $requirementIds = []; //  ADDED

        foreach ($logs as $log) {
            if ($log->type === 'visit_created') {
                $visitIds[] = $log->reference_id;
            }
            if ($log->type === 'comment_added' || $log->type === 'calling_comment') {
                $commentIds[] = $log->reference_id;
            }
            if ($log->type === 'requirement_added') { //  ADDED
                $requirementIds[] = $log->reference_id;
            }
        }

        /* ================= VISIT NUMBER ================= */
        $visitsWithNumber = collect();

        if (!empty($visitIds)) {
            $visitsWithNumber = DB::table('visit_schedules as v1')
                ->select(
                    'v1.id',
                    DB::raw('(
            SELECT COUNT(*)
            FROM visit_schedules v2
            WHERE v2.reference_type = "lead"    
            AND v2.reference_id = ' . $leadId . '
            AND v2.created_at <= v1.created_at
        ) as visit_number')
                )
                ->where('v1.reference_type', 'lead')
                ->where('v1.reference_id', $leadId)
                ->get()
                ->keyBy('id');
        }

        /* ================= FETCH VISITS ================= */
        $visits = collect();

        if (!empty($visitIds)) {
            $visitsQuery = DB::table('visit_schedules')
                ->leftJoin('users', 'visit_schedules.user_id', '=', 'users.id')
                ->whereIn('visit_schedules.id', $visitIds);

            if (!empty($type) && in_array($type, ['Re-Visit', 'visit'])) {
                $visitsQuery->where('visit_schedules.visit_type', $type);
            }

            $visits = $visitsQuery->select(
                'visit_schedules.id',
                'visit_schedules.reference_type',
                'visit_schedules.visit_type',
                'visit_schedules.location',
                'visit_schedules.followup_date_from',
                'visit_schedules.time',
                'visit_schedules.priority',
                'users.user_name as assigned_to'
            )
                ->get()
                ->keyBy('id');
        }

        /* ================= VISIT REQUIREMENTS ================= */
        $visitRequirements = collect();

        if (!empty($visitIds)) {
            $visitRequirements = DB::table('requirement_bucket')
                ->leftJoin('companies', 'requirement_bucket.assign_dealer', '=', 'companies.id')
                ->where('requirement_bucket.source_type', 'visit')
                ->whereIn('requirement_bucket.source_id', $visitIds)
                ->select(
                    'requirement_bucket.id',
                    'requirement_bucket.source_id',
                    'requirement_bucket.quantity',
                    'requirement_bucket.quantity_type',
                    'requirement_bucket.status',
                    'companies.owner_name as assign_dealer_name',
                    'companies.email as assign_dealer_email',
                    'companies.phone as assign_dealer_phone'
                )
                ->get()
                ->groupBy('source_id');
        }

        /* ================= DIRECT REQUIREMENTS (from logs) ================= */
        $directRequirements = collect(); //  ADDED

        if (!empty($requirementIds)) {
            $directRequirements = DB::table('requirement_bucket')
                ->leftJoin('companies', 'requirement_bucket.assign_dealer', '=', 'companies.id')
                ->whereIn('requirement_bucket.id', $requirementIds)
                ->select(
                    'requirement_bucket.id',
                    'requirement_bucket.source_type',
                    'requirement_bucket.source_id',
                    'requirement_bucket.quantity',
                    'requirement_bucket.quantity_type',
                    'requirement_bucket.status',
                    'requirement_bucket.created_at',
                    'companies.owner_name as assign_dealer_name',
                    'companies.email as assign_dealer_email',
                    'companies.phone as assign_dealer_phone'
                )
                ->get()
                ->keyBy('id');
        }

        /* ================= VISIT COMMENTS ================= */
        $visitComments = collect();
        $visitReplies = collect();

        if (!empty($visitIds)) {

            $visitComments = DB::table('lead_comments')
                ->leftJoin('users', 'lead_comments.added_by', '=', 'users.id')
                ->leftJoin('usr_roles', 'usr_roles.id', '=', 'users.role_id')
                ->where('lead_comments.source_type', 'visit')
                ->whereIn('lead_comments.source_id', $visitIds)
                ->whereNull('lead_comments.parent_id')
                ->select(
                    'lead_comments.id',
                    'lead_comments.source_id',
                    'lead_comments.comment',
                    'lead_comments.created_at',
                    'users.id as added_by_id',
                    'users.user_name as added_by_name',
                    'users.role_id as added_by_role_id',
                    'usr_roles.role_name as added_by_role_name'
                )
                ->get();

            $visitCommentIds = $visitComments->pluck('id');

            $visitReplies = DB::table('lead_comments')
                ->leftJoin('users', 'lead_comments.added_by', '=', 'users.id')
                ->leftJoin('usr_roles', 'usr_roles.id', '=', 'users.role_id')
                ->whereIn('lead_comments.parent_id', $visitCommentIds)
                ->select(
                    'lead_comments.id',
                    'lead_comments.parent_id',
                    'lead_comments.comment',
                    'lead_comments.created_at',
                    'users.id as added_by_id',
                    'users.user_name as added_by_name',
                    'users.role_id as added_by_role_id',
                    'usr_roles.role_name as added_by_role_name'
                )
                ->orderByDesc('lead_comments.created_at')
                ->get()
                ->groupBy('parent_id');

            $visitComments = $visitComments->groupBy('source_id');

            foreach ($visitComments as $vId => $comments) {
                foreach ($comments as $comment) {
                    $comment->replies = collect($visitReplies[$comment->id] ?? [])
                        ->take(3)
                        ->values();
                }
            }
        }

        /* ================= COMMENTS ================= */
        $comments = collect();
        $replies = collect();

        if (!empty($commentIds)) {

            $comments = DB::table('lead_comments')
                ->leftJoin('users', 'lead_comments.added_by', '=', 'users.id')
                ->leftJoin('usr_roles', 'usr_roles.id', '=', 'users.role_id')
                ->whereIn('lead_comments.id', $commentIds)
                ->select(
                    'lead_comments.id',
                    'lead_comments.comment',
                    'lead_comments.followup_date',
                    'lead_comments.followup_time',
                    'lead_comments.created_at',
                    'users.id as added_by_id',
                    'users.user_name as added_by_name',
                    'users.role_id as added_by_role_id',
                    'usr_roles.role_name as added_by_role_name'
                )
                ->get()
                ->keyBy('id');

            $replies = DB::table('lead_comments')
                ->leftJoin('users', 'lead_comments.added_by', '=', 'users.id')
                ->leftJoin('usr_roles', 'usr_roles.id', '=', 'users.role_id')
                ->whereIn('lead_comments.parent_id', $commentIds)
                ->select(
                    'lead_comments.id',
                    'lead_comments.parent_id',
                    'lead_comments.comment',
                    'lead_comments.created_at',
                    'users.id as added_by_id',
                    'users.user_name as added_by_name',
                    'users.role_id as added_by_role_id',
                    'usr_roles.role_name as added_by_role_name'
                )
                ->orderByDesc('lead_comments.created_at')
                ->get()
                ->groupBy('parent_id');
        }

        /* ================= FINAL BUILD ================= */
        $history = [];

        foreach ($logs as $log) {

            if ($log->type === 'visit_created') {
                $visit = $visits[$log->reference_id] ?? null;

                if ($visit) {

                    $requirements = $visitRequirements[$visit->id] ?? [];

                    // 🔥 REQUIREMENT FILTER
                    if ($type === 'requirement' && empty($requirements)) {
                        continue;
                    }

                    $history[] = [
                        'type' => 'visit',
                        'created_at' => $log->created_at,
                        'user' => $this->historyActor($log),
                        'data' => [
                            'visit' => $visit,
                            'visit_number' => $visitsWithNumber[$visit->id]->visit_number ?? null,
                            'requirements' => $requirements,
                            'comments' => collect($visitComments[$visit->id] ?? [])->take(3)->values(),
                        ]
                    ];
                }
            }

            if ($log->type === 'comment_added' && $type !== 'requirement') {
                $comment = $comments[$log->reference_id] ?? null;

                if ($comment) {
                    $history[] = [
                        'type' => 'comment',
                        'created_at' => $log->created_at,
                        'user' => $this->historyActor($log),
                        'data' => [
                            'comment' => $comment,
                            'replies' => collect($replies[$comment->id] ?? [])->take(3)->values()
                        ]
                    ];
                }
            }

            if ($log->type === 'calling_comment' && $type !== 'requirement') {
                $comment = $comments[$log->reference_id] ?? null;

                if ($comment) {
                    $history[] = [
                        'type' => 'calling_comment',
                        'created_at' => $log->created_at,
                        'user' => $this->historyActor($log),
                        'data' => [
                            'comment' => $comment,
                            'replies' => collect($replies[$comment->id] ?? [])->take(3)->values()
                        ]
                    ];
                }
            }

            // 👈 ADDED: requirement_added log handling
            if ($log->type === 'requirement_added') {
                $requirement = $directRequirements[$log->reference_id] ?? null;

                if ($requirement) {
                    $history[] = [
                        'type' => 'requirement',
                        'created_at' => $log->created_at,
                        'user' => $this->historyActor($log),
                        'data' => $requirement
                    ];
                }
            }

            if ($type === 'all') {
                if ($log->type === 'lead_created') {
                    $history[] = [
                        'type' => 'lead_created',
                        'created_at' => $log->created_at,
                        'user' => $this->historyActor($log),
                        'data' => [
                            'message' => 'Lead created'
                        ]
                    ];
                }

                if ($log->type === 'lead_status_updated') {
                    $history[] = [
                        'type' => 'lead_status_updated',
                        'created_at' => $log->created_at,
                        'user' => $this->historyActor($log),
                        'data' => [
                            'description' => $log->description
                        ]
                    ];
                }
            }
        }
        $totalLogs = $logsQuery->count();
        $lastPage = ceil($totalLogs / $limit);

        return [
            'data' => $history,
            'meta' => [
                'current_page' => (int) $page,
                'last_page' => (int) $lastPage,
                'total' => (int) $totalLogs,
                'has_more' => $hasMore
            ]
        ];
    }

    public function view($leadId)
    {
        /* ================= LEAD ================= */
        $query = DB::table('leads')
            ->leftJoin('users', 'leads.agent_id', '=', 'users.id')
            ->leftJoin('companies', 'leads.assign_dealer', '=', 'companies.id')
            ->select(
                'leads.*',
                'users.user_name as agent_name',
                'users.email as agent_email',
                'companies.owner_name as dealer_name',
                'companies.email as dealer_email',
                'companies.phone as dealer_phone'
            )
            ->where('leads.id', $leadId);

        // First fetch lead_source_type
        $leadType = DB::table('leads')->where('id', $leadId)->value('lead_source_type');

        if ($leadType != 'own') {
            $query->leftJoin('companies as lead_source', 'leads.lead_source_id', '=', 'lead_source.id')
                ->addSelect(
                    'lead_source.owner_name as lead_source_name',
                    'lead_source.email as lead_source_email',
                    'lead_source.phone as lead_source_phone'
                );
        }

        $responseData = $query->first();

        $responseData->lead_images = DB::table('lead_images')
            ->leftJoin('users', 'lead_images.uploaded_by', '=', 'users.id')
            ->where('lead_id', $leadId)
            ->select('lead_images.*', 'users.user_name as uploaded_by_name')
            ->get();

        $responseData->total_callings = DB::table('lead_comments')
            ->where('source_id', $leadId)
            ->where('source_type', 'calling')
            ->whereNull('parent_id')
            ->count();

        // $responseData->lead_history = $this->getLeadHistory($leadId);

        return [
            'success' => true,
            'message' => 'Lead data fetched successfully.',
            'data' => $responseData,
        ];
    }
    public function viewApp($leadId)
    {
        /* ================= LEAD ================= */
        $query = DB::table('leads')
            ->leftJoin('users', 'leads.agent_id', '=', 'users.id')
            ->leftJoin('companies', 'leads.assign_dealer', '=', 'companies.id')
            ->select(
                'leads.*',
                'users.user_name as agent_name',
                'users.email as agent_email',
                'companies.owner_name as dealer_name',
                'companies.email as dealer_email',
                'companies.phone as dealer_phone'
            )
            ->where('leads.id', $leadId);

        // lead_source_type
        $leadType = DB::table('leads')
            ->where('id', $leadId)
            ->value('lead_source_type');

        if ($leadType != 'own') {
            $query->leftJoin('companies as lead_source', 'leads.lead_source_id', '=', 'lead_source.id')
                ->addSelect(
                    'lead_source.owner_name as lead_source_name',
                    'lead_source.email as lead_source_email',
                    'lead_source.phone as lead_source_phone'
                );
        }

        $responseData = $query->first();

        /* ================= NULL SAFETY ================= */
        if (!$responseData) {
            return [
                'success' => false,
                'message' => 'Lead not found',
                'data' => null,
            ];
        }

        /* ================= IMAGES ================= */
        // $responseData->lead_images = DB::table('lead_images')
        //     ->leftJoin('users', 'lead_images.uploaded_by', '=', 'users.id')
        //     ->where('lead_id', $leadId)
        //     ->select('lead_images.*', 'users.user_name as uploaded_by_name')
        //     ->get();
        $responseData->lead_images = DB::table('lead_images')
            ->leftJoin('users', 'lead_images.uploaded_by', '=', 'users.id')
            ->where('lead_id', $leadId)
            ->select(
                'lead_images.*',
                'users.user_name as uploaded_by_name'
            )
            ->get()
            ->map(function ($image) {

                $image->image_url = url('image/' . $image->image_path);

                return $image;

            });

        $visits = DB::table('visit_schedules')
            ->where('reference_type', 'lead')
            ->where('reference_id', $leadId)
            ->orderBy('id', 'desc')
            ->get();



        /* ================= REQUIREMENTS ================= */

        $requirement = DB::table('requirement_bucket')
            ->where('source_type', 'lead')
            ->where('source_id', $leadId)
            ->first();



        $responseData->visits = $visits->map(function ($visit) use ($requirement) {


            $visit->immediate_quantity =
                $requirement->quantity ?? "";


            $visit->immediate_unit =
                $requirement->quantity_type ?? "mt";


            $visit->date_of_visit =
                $visit->followup_date_from;


            return $visit;

        });

        /* ================= RESPONSE ================= */
        return [
            'success' => true,
            'message' => 'Lead data fetched successfully.',
            'data' => $responseData,
        ];
    }
    public function create($data)
    {
        DB::beginTransaction();

        try {
            $data['create_by'] = auth()->id();
            $lead = LeadModules::create($data);
            $leadLogService = new LeadLogService();

            $leadLogService->createLog(
                $lead->id,
                'lead_created',
                $lead->id,
                auth()->id()
            );

            /**
             * Create Visit Automatically
             */
            $visitData = [
                'user_id' => $data['agent_id'],
                'reference_type' => 'lead',
                'reference_id' => $lead->id,
                'visit_type' => 'visit',
                'visit_mode' => 'visit',
                'purpose' => 'Lead Visit',
                'location' => $data['address'],
                'followup_date_from' => $data['date_of_visit'],
                'followup_date_to' => $data['date_of_visit'],
                'time' => null,
                'status' => 1,
                'priority' => 'medium',
                'assign_dealer' => $data['assign_dealer'] ?? null,
            ];

            if (isset($data['immediate_quantity']) && !empty($data['immediate_quantity'])) {
                $visitData['requirement'] = [
                    [
                        'requirement' => 'TATA Tiscon 550SD',
                        'quantity' => $data['immediate_quantity'],
                        'quantity_type' => $data['immediate_unit'],
                        'source_type' => 'lead',
                        'source_id' => $lead->id,
                    ]
                ];
            }


            $visitService = new Visit_Schedule();
            $visitService->createVisit($visitData, false);

            if (!empty($data['image'])) {

                $imageService = new LeadImageServices();

                $imageService->processLeadImages(
                    $lead->id,
                    $data['image']
                );
            }

            if (!empty($data['remarks'])) {
                $visitService->createComment(
                    [
                        'source_type' => 'lead',
                        'source_id' => $lead->id,
                        'parent_id' => null,
                        'comment' => $data['remarks'],
                        'user_id' => auth()->id(),
                    ],
                    $lead->id
                );
            }


            DB::commit();

            return [
                "success" => true,
                "message" => "Lead has been created successfully.",
                "data" => $lead,
            ];
        } catch (Exception $e) {

            DB::rollBack();
            throw $e;
        }
    }

    public function createByAgent($data)
    {
        try {
            DB::beginTransaction();
            $data['agent_id'] = auth()->id();
            $data['create_by'] = auth()->id();

            $lead = LeadModules::create($data);
            $leadLogService = new LeadLogService();

            $leadLogService->createLog(
                $lead->id,
                'lead_created',
                $lead->id,
                auth()->id()
            );

            /**
             * Create Visit Automatically
             */
            $visitData = [
                'user_id' => $data['agent_id'],
                'reference_type' => 'lead',
                'reference_id' => $lead->id,
                'visit_type' => 'visit',
                'visit_mode' => 'visit',
                'purpose' => 'Lead Visit',
                'location' => $data['address'],
                'followup_date_from' => $data['date_of_visit'],
                'followup_date_to' => $data['date_of_visit'],
                'time' => null,
                'status' => 1,
                'priority' => 'medium',
                'assign_dealer' => $data['assign_dealer'] ?? null,

                'requirement' => [
                    [
                        'requirement' => 'TATA Tiscon 550SD',
                        'quantity' => $data['immediate_quantity'],
                        'quantity_type' => $data['immediate_unit'],
                        'source_type' => 'lead',
                        'source_id' => $lead->id,
                    ]
                ]
            ];

            $visitService = new Visit_Schedule();
            $visitService->createVisit($visitData, false);

            if (!empty($data['image'])) {

                $imageService = new LeadImageServices();

                $imageService->processLeadImages(
                    $lead->id,
                    $data['image']
                );
            }

            if (!empty($data['remarks'])) {
                $visitService->createComment(
                    [
                        'source_type' => 'lead',
                        'source_id' => $lead->id,
                        'parent_id' => null,
                        'comment' => $data['remarks'],
                        'user_id' => auth()->id(),
                    ],
                    $lead->id
                );
            }
            $locationService = new VisitLocationService();

            $locationService->store(
                auth()->id(),
                $data['latitude'] ?? null,
                $data['longitude'] ?? null,
                $lead->id,
                'lead'
            );
            DB::commit();
            return [
                "success" => true,
                "message" => "Lead has been created successfully.",
                "data" => $lead,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }


    public function update($leadId, array $data = [])
    {
        DB::beginTransaction();
        try {
            $updated = LeadModules::where("id", $leadId)->update($data);

            DB::commit();
            return [
                "status" => "success",
                "message" => "Lead updated successfully.",
                "data" => $updated,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                "status" => "error",
                "message" => $e->getMessage(),
                "error" => $e->getMessage(),
            ];
        }
    }
    public function updateByAgent($leadId, array $data = [])
    {
        DB::beginTransaction();

        try {

            /*
            |--------------------------------------------------------------------------
            | Update Lead
            |--------------------------------------------------------------------------
            */

            $lead = LeadModules::findOrFail($leadId);


            $lead->update([

                'customer_name' => $data['customer_name'] ?? $lead->customer_name,
                'phone_number' => $data['phone_number'] ?? $lead->phone_number,
                'email' => $data['email'] ?? $lead->email,
                'address' => $data['address'] ?? $lead->address,

                'pin_code' => $data['pin_code'] ?? $lead->pin_code,
                'state' => $data['state'] ?? $lead->state,
                'district' => $data['district'] ?? $lead->district,
                'taluka' => $data['taluka'] ?? $lead->taluka,

                'interaction_type' =>
                    $data['interaction_type'] ?? $lead->interaction_type,

                'stage_of_construction' =>
                    $data['stage_of_construction'] ?? $lead->stage_of_construction,

                'estimated_construction_area' =>
                    array_key_exists('estimated_construction_area', $data)
                    ? $data['estimated_construction_area']
                    : $lead->estimated_construction_area,

                'cement_brand' =>
                    array_key_exists('cement_brand', $data)
                    ? $data['cement_brand']
                    : $lead->cement_brand,

                'lead_status' =>
                    $data['lead_status'] ?? $lead->lead_status,

                'client_interest' =>
                    $data['client_interest'] ?? $lead->client_interest,

                'lead_source_type' =>
                    $data['lead_source_type'] ?? $lead->lead_source_type,

                'lead_source_id' =>
                    $data['lead_source_id'] ?? $lead->lead_source_id,

                'assign_dealer' =>
                    $data['assign_dealer'] ?? $lead->assign_dealer,

                'deal_quantity' =>
                    $data['deal_quantity'] ?? $lead->deal_quantity,

                'deal_unit' =>
                    $data['deal_unit'] ?? $lead->deal_unit,

                'expected_purchase_date' =>
                    $data['expected_purchase_date'] ?? $lead->expected_purchase_date,

                'consumer_finance' =>
                    $data['consumer_finance'] ?? $lead->consumer_finance,

            ]);


            $visit = DB::table('visit_schedules')
                ->where('reference_type', 'lead')
                ->where('reference_id', $leadId)
                ->latest('id')
                ->first();



            if ($visit) {

                DB::table('visit_schedules')
                    ->where('id', $visit->id)
                    ->update([

                        'location' =>
                            $data['address'] ?? $visit->location,


                        'followup_date_from' =>
                            $data['date_of_visit']
                            ?? $visit->followup_date_from,


                        'followup_date_to' =>
                            $data['date_of_visit']
                            ?? $visit->followup_date_to,


                        'updated_at' => now()

                    ]);

            }


            $requirement = DB::table('requirement_bucket')
                ->where('source_type', 'lead')
                ->where('source_id', $leadId)
                ->first();



            if ($requirement) {

                DB::table('requirement_bucket')
                    ->where('id', $requirement->id)
                    ->update([

                        'quantity' =>
                            $data['immediate_quantity']
                            ?? $requirement->quantity,


                        'quantity_type' =>
                            $data['immediate_unit']
                            ?? $requirement->quantity_type,


                        'updated_at' => now()

                    ]);

            } else {


                DB::table('requirement_bucket')
                    ->insert([

                        'requirement' => 'TATA Tiscon 550SD',

                        'quantity' => $data['immediate_quantity'] ?? 0,

                        'quantity_type' => $data['immediate_unit'] ?? 'mt',

                        'source_type' => 'lead',

                        'source_id' => $leadId,

                        'created_at' => now(),

                        'updated_at' => now()

                    ]);

            }


            /*
            |--------------------------------------------------------------------------
            | Images
            |--------------------------------------------------------------------------
            */

            /*
           |--------------------------------------------------------------------------
           | Sync Images
           |--------------------------------------------------------------------------
           */

            if (isset($data['image']) && is_array($data['image'])) {


                // Images coming from frontend
                $currentImages = $data['image'];



                // Images currently stored in DB
                $oldImages = DB::table('lead_images')
                    ->where('lead_id', $leadId)
                    ->pluck('image_path')
                    ->toArray();



                /*
                |--------------------------------------------------------------------------
                | Delete removed images
                |--------------------------------------------------------------------------
                */

                $imagesToDelete = array_diff(
                    $oldImages,
                    $currentImages
                );



                foreach ($imagesToDelete as $image) {


                    DB::table('lead_images')
                        ->where('lead_id', $leadId)
                        ->where('image_path', $image)
                        ->delete();



                    // optional remove physical file

                    $path = public_path('image/' . $image);


                    if (file_exists($path)) {
                        unlink($path);
                    }

                }



                /*
                |--------------------------------------------------------------------------
                | Add new images
                |--------------------------------------------------------------------------
                */

                $imageService = new LeadImageServices();


                $imageService->processExistingLeadImages(
                    $leadId,
                    $currentImages
                );

            }


            /*
          |--------------------------------------------------------------------------
          | Update Remarks
          |--------------------------------------------------------------------------
          */

            if (!empty($data['remarks'])) {


                $comment = LeadComment::where('source_type', 'lead')
                    ->where('source_id', $leadId)
                    ->whereNull('parent_id')
                    ->latest('id')
                    ->first();


                if ($comment) {

                    $comment->update([
                        'comment' => $data['remarks'],
                        'added_by' => auth()->id(),
                    ]);


                } else {


                    LeadComment::create([

                        'source_type' => 'lead',

                        'source_id' => $leadId,

                        'parent_id' => null,

                        'comment' => $data['remarks'],

                        'added_by' => auth()->id(),

                    ]);

                }

            }

            if (isset($data['latitude']) || isset($data['longitude'])) {


                $locationService = new VisitLocationService();


                $locationService->store(

                    auth()->id(),

                    $data['latitude'] ?? null,

                    $data['longitude'] ?? null,

                    $leadId,

                    'lead'

                );

            }



            DB::commit();


            return [

                "status" => "success",

                "message" => "Lead updated successfully.",

                "data" => $lead

            ];


        } catch (\Exception $e) {


            DB::rollBack();


            return [

                "status" => "error",

                "message" => $e->getMessage(),

                "error" => $e->getMessage()

            ];

        }
    }

    public function updateStatus($leadId, $status)
    {
        DB::beginTransaction();
        try {
            LeadModules::where("id", $leadId)->update(['lead_status' => $status]);
            $leadLogService = new LeadLogService();

            $leadLogService->createLog(
                $leadId,
                'lead_status_updated',
                $leadId,
                auth()->id(),
                'Lead status updated to ' . $status
            );

            DB::commit();
            return [
                "status" => "success",
                "message" => "Lead status updated successfully.",
                "data" => [],
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    private function historyActor($row): ?array
    {
        $userId = $row->user_id ?? $row->created_by ?? null;

        if (empty($userId)) {
            return null;
        }

        return [
            'id' => (int) $userId,
            'user_name' => $row->user_name ?? null,
            'role_id' => isset($row->role_id) ? (int) $row->role_id : null,
            'role_name' => $row->role_name ?? null,
        ];
    }
}
