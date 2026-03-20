<?php

namespace App\Services\Lead;

use App\Models\Leads\LeadModules;
use Illuminate\Support\Facades\DB;
use App\Repositories\KPI\kpi;
use Exception;
use App\Services\Users\Visit_Schedule;
use App\Services\Lead\LeadImageServices;
use App\Services\Lead\LeadLogService;

class LeadService
{
    public function index()
    {
        $filters = request()->post("filter");
        $view = request()->get('view') ??  null;
        if ($view === 'kpi') {
            return [
                'status' => 'success',
                'message' => 'lead fetch successfully.',
                'data' =>  [],
                'meta' =>  [],
                'kpi' => (new kpi)->leads(),
            ];
        }
        $cleanFilters = array_filter(
            [
                "leads.id" => $filters["leadId"] ?? null,
                "leads.customer_name" => !empty($filters["customerName"])
                    ? ["like" => $filters["customerName"]]
                    : null,
                "leads.phone_number" => !empty($filters["phoneNumber"])
                    ? ["like" => $filters["phoneNumber"]]
                    : null,
                "leads.email" => !empty($filters["email"])
                    ? ["like" => $filters["email"]]
                    : null,
                "leads.agent_id" => !empty($filters["agent_id"])
                    ? ["like" => $filters["agent_id"]]
                    : null,
                "leads.created_at" =>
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

        try {
            $lead_table = (new \App\Services\Global_Service\table())->getTableData(
                [
                    "table" => "leads",
                    "select" => ["leads.*", "users.user_name as responsive_person_name",  "users.email as responsive_person_email"],
                    'joins' => [
                        [
                            'type' => 'left',
                            'table' => 'users',
                            'on' => ['leads.agent_id', '=', 'users.id']
                        ]
                    ],
                    "filters" => $cleanFilters,
                ]
            );
            return [
                "status" => "success",
                "message" => "Company record fetch successfully.",
                "data" => $lead_table["data"] ?? [],
                "meta" => $lead_table["meta"] ?? [],
            ];
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function lead_list()
    {
        $status = request()->get("status");

        $filters = request()->post("filter");
        $view = request()->get('view') ??  null;
        if ($view === 'kpi') {
            return [
                'status' => 'success',
                'message' => 'lead fetch successfully.',
                'data' =>  [],
                'meta' =>  [],
                'kpi' => (new kpi)->leads(),
            ];
        }

        $cleanFilters = array_filter([
            'leads.id' => $filters['leadId'] ?? null,
            'leads.customer_name' => $filters['customerName'] ?? null,
            'leads.phone_number' => $filters['phoneNumber'] ?? null,
            'leads.email' => $filters['email'] ?? null,
            'leads.created_at' => !empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to']) ? ["between" => [$filters['dateRange']['from'], $filters['dateRange']['to']],] : null,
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
                    "select" => ["leads.*", "users.user_name as responsive_person_name",  "users.email as responsive_person_email"],
                    'joins' => [
                        [
                            'type' => 'left',
                            'table' => 'users',
                            'on' => ['leads.agent_id', '=', 'users.id']
                        ]
                    ],
                    "filters" => $cleanFilters,
                    'custom_query' => function ($query) use ($status, $filters) {
                        if ($status !== "all" && !is_null($status)) {
                            $query->where('leads.lead_status', $status);
                        }
                        if (empty($filters['agent_id'])) {
                            $query->where('leads.agent_id', auth()->id());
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

    public function getLeadHistory($leadId, $limit = 20)
    {
        $fetchLimit = $limit + 1;

        /* ================= GET LOGS ================= */
        $logs = DB::table('lead_logs')
            ->where('lead_id', $leadId)
            ->orderByDesc('created_at')
            ->limit($fetchLimit)
            ->get();

        $hasMore = $logs->count() > $limit;
        $logs = $logs->take($limit)->values();

        /* ================= COLLECT IDS ================= */
        $visitIds = [];
        $commentIds = [];

        foreach ($logs as $log) {
            if ($log->type === 'visit_created') {
                $visitIds[] = $log->reference_id;
            }
            if ($log->type === 'comment_added') {
                $commentIds[] = $log->reference_id;
            }
        }

        /* ================= VISIT NUMBER (MySQL 8+) ================= */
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
            $visits = DB::table('visit_schedules')
                ->leftJoin('users', 'visit_schedules.user_id', '=', 'users.id')
                ->whereIn('visit_schedules.id', $visitIds)
                ->select(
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

        /* ================= VISIT COMMENTS ================= */
        $visitComments = collect();
        $visitReplies = collect();

        if (!empty($visitIds)) {

            $visitComments = DB::table('lead_comments')
                ->leftJoin('users', 'lead_comments.added_by', '=', 'users.id')
                ->where('lead_comments.source_type', 'visit')
                ->whereIn('lead_comments.source_id', $visitIds)
                ->whereNull('lead_comments.parent_id')
                ->select(
                    'lead_comments.id',
                    'lead_comments.source_id', // ✅ FIXED
                    'lead_comments.comment',
                    'lead_comments.created_at',
                    'users.user_name as added_by_name'
                )
                ->get();

            $visitCommentIds = $visitComments->pluck('id');

            $visitReplies = DB::table('lead_comments')
                ->leftJoin('users', 'lead_comments.added_by', '=', 'users.id')
                ->whereIn('lead_comments.parent_id', $visitCommentIds)
                ->select(
                    'lead_comments.id',
                    'lead_comments.parent_id',
                    'lead_comments.comment',
                    'lead_comments.created_at',
                    'users.user_name as added_by_name'
                )
                ->orderByDesc('lead_comments.created_at')
                ->get()
                ->groupBy('parent_id'); // ✅ FIXED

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
                ->whereIn('lead_comments.id', $commentIds)
                ->select(
                    'lead_comments.id',
                    'lead_comments.comment',
                    'lead_comments.created_at',
                    'users.user_name as added_by_name'
                )
                ->get()
                ->keyBy('id');

            $replies = DB::table('lead_comments')
                ->leftJoin('users', 'lead_comments.added_by', '=', 'users.id')
                ->whereIn('lead_comments.parent_id', $commentIds)
                ->select(
                    'lead_comments.id',
                    'lead_comments.parent_id',
                    'lead_comments.comment',
                    'lead_comments.created_at',
                    'users.user_name as added_by_name'
                )
                ->orderByDesc('lead_comments.created_at')
                ->get()
                ->groupBy('parent_id'); // ✅ FIXED
        }

        /* ================= FINAL BUILD ================= */
        $history = [];

        foreach ($logs as $log) {

            if ($log->type === 'visit_created') {
                $visit = $visits[$log->reference_id] ?? null;

                if ($visit) {
                    $history[] = [
                        'type' => 'visit',
                        'created_at' => $log->created_at,
                        'data' => [
                            'visit' => $visit,
                            'visit_number' => $visitsWithNumber[$visit->id]->visit_number ?? null,
                            'requirements' => $visitRequirements[$visit->id] ?? [],
                            'comments' => collect($visitComments[$visit->id] ?? [])->take(3)->values(),
                        ]
                    ];
                }
            }

            if ($log->type === 'comment_added') {
                $comment = $comments[$log->reference_id] ?? null;

                if ($comment) {
                    $history[] = [
                        'type' => 'comment',
                        'created_at' => $log->created_at,
                        'data' => [
                            'comment' => $comment,
                            'replies' => collect($replies[$comment->id] ?? [])->take(3)->values()
                        ]
                    ];
                }
            }

            if ($log->type === 'lead_created') {
                $history[] = [
                    'type' => 'lead_created',
                    'created_at' => $log->created_at,
                    'data' => [
                        'message' => 'Lead created'
                    ]
                ];
            }
        }

        return [
            'has_more' => $hasMore,
            'data' => $history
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

        $responseData->lead_history = $this->getLeadHistory($leadId);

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
                        'source_type' => 'visit',
                        'source_id' => $lead->id,
                    ]
                ]
            ];

            $visitService = new Visit_Schedule();
            $visitService->createVisit($visitData);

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
            $data['agent_id'] = auth()->id();
            $lead = LeadModules::create($data);
            return [
                "success" => true,
                "message" => "Lead has been created successfully.",
                "data" => $lead,
            ];
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function update($leadId, array $data = [])
    {
        DB::beginTransaction();
        try {
            $data['agent_id'] = isset($data['assign_to']) ? $data['assign_to'] : NULL;
            unset($data['assign_to']);
            $updated = LeadModules::where("id", $leadId)->update($data);
            DB::commit();
            return [
                "status" => "success",
                "message" => "Company updated successfully.",
                "data" => [],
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

    public function updateStatus($leadId, $status)
    {
        try {
            LeadModules::where("id", $leadId)->update(['lead_status' => $status]);
            return [
                "status" => "success",
                "message" => "Lead status updated successfully.",
                "data" => [],
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
