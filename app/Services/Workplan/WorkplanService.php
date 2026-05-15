<?php

namespace App\Services\Workplan;

use App\Models\Workplan;
use Illuminate\Http\Request;
use App\Traits\UserHierarchy;
use Illuminate\Support\Facades\DB;
use App\Services\Workplan\WorkplanNotifiaction;

class WorkplanService
{
    public function __construct(private Workplancache $cache) {}

    public function groupedSummary(Request $request): array
    {
        $filter = $request->input('filter', []);

        $page  = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 20);

        $dateFrom = isset($filter['date']['start'])
            ? date('Y-m-d', strtotime($filter['date']['start']))
            : null;

        $dateTo = isset($filter['date']['end'])
            ? date('Y-m-d', strtotime($filter['date']['end']))
            : null;

        // Cache Key

        $cacheKey = $this->cache->summaryKey([

            'date_from' => $dateFrom,
            'date_to'   => $dateTo,

            'state'     => $filter['state'] ?? null,
            'city'      => $filter['city'] ?? null,
            'user_id'   => $filter['user_id'] ?? null,

            'page'      => $page,
            'limit'     => $limit,
        ]);

        // Cache Remember

        $data = $this->cache->remember(
            $cacheKey,

            function () use (
                $filter,
                $dateFrom,
                $dateTo,
                $page,
                $limit
            ) {

                $query = Workplan::query()

                    ->leftJoin(
                        'users',
                        'users.id',
                        '=',
                        'usr_work_plans.user_id'
                    )

                    ->leftJoin(
                        DB::raw('(
                            SELECT
                                wp_inner.user_id,
                                COUNT(cr.id) AS pending_requests
                            FROM usr_work_plans wp_inner
                            INNER JOIN usr_work_plan_change_requests cr
                                ON cr.work_plan_id = wp_inner.id
                                AND cr.status = "pending"
                            GROUP BY wp_inner.user_id
                        ) AS cr_counts'),
                        'cr_counts.user_id',
                        '=',
                        'usr_work_plans.user_id'
                    );

                // User Hierarchy Scope

                UserHierarchy::applyUserScope(
                    $query,
                    'users'
                );

                // Select


                $query->select(

                    'usr_work_plans.user_id',

                    'users.user_name',

                    'users.email as user_email',

                    DB::raw('COUNT(*) as total'),

                    DB::raw(
                        'MAX(usr_work_plans.date) as last_date'
                    ),

                    DB::raw(
                        'GROUP_CONCAT(
                            DISTINCT usr_work_plans.city
                            ORDER BY usr_work_plans.city
                            SEPARATOR ","
                        ) as cities'
                    ),

                    DB::raw(
                        'GROUP_CONCAT(
                            DISTINCT usr_work_plans.state
                            ORDER BY usr_work_plans.state
                            SEPARATOR ","
                        ) as states'
                    ),

                    DB::raw(
                        'COALESCE(
                            MAX(cr_counts.pending_requests),
                            0
                        ) as pending_requests'
                    )
                )

                    ->groupBy(
                        'usr_work_plans.user_id',
                        'users.user_name',
                        'users.email'
                    );

                // Filters


                if ($dateFrom && $dateTo) {

                    $query->whereBetween(
                        'usr_work_plans.date',
                        [$dateFrom, $dateTo]
                    );
                }

                if (!empty($filter['state'])) {

                    $query->where(
                        'usr_work_plans.state',
                        'LIKE',
                        "%" . $filter['state'] . "%"
                    );
                }

                if (!empty($filter['city'])) {

                    $query->where(
                        'usr_work_plans.city',
                        'LIKE',
                        "%" . $filter['city'] . "%"
                    );
                }

                if (!empty($filter['user_id'])) {

                    $query->where(
                        'usr_work_plans.user_id',
                        $filter['user_id']
                    );
                }

                // Pagination

                $result = $query
                    ->orderByDesc('total')
                    ->paginate(
                        $limit,
                        ['*'],
                        'page',
                        $page
                    );

                // Response

                return [

                    'data' => collect($result->items())
                        ->map(fn($row) => [

                            'user_id' => $row->user_id,

                            'user_name' => $row->user_name,

                            'user_email' => $row->user_email,

                            'total' => (int) $row->total,

                            'lastDate' => $row->last_date,

                            'cities' => $row->cities
                                ? explode(',', $row->cities)
                                : [],

                            'states' => $row->states
                                ? explode(',', $row->states)
                                : [],

                            'pending_requests' =>
                            (int) $row->pending_requests,
                        ]),

                    'meta' => [

                        'total' =>
                        $result->total(),

                        'active_page' =>
                        $result->currentPage(),

                        'limit' =>
                        $result->perPage(),

                        'pages' =>
                        $result->lastPage(),
                    ],
                ];
            }
        );

        return [

            'data' => $data['data'],

            'message' => $data['data']->isEmpty()
                ? 'No data found'
                : 'Success',

            'meta' => $data['meta'],
        ];
    }



    public function agentPlans(Request $request, int $userId): array
    {

        $filter = $request->input('filter', []);
        $dateFrom = isset($filter['date']['start'])
            ? date('Y-m-d', strtotime($filter['date']['start']))
            : null;

        $dateTo = isset($filter['date']['end'])
            ? date('Y-m-d', strtotime($filter['date']['end']))
            : null;

        // Cache Key

        $cacheKey = $this->cache->agentKey(
            $userId,
            [
                'date_from' => $dateFrom,
                'date_to'   => $dateTo,
            ]
        );

        // Cache Remember

        $data = $this->cache->remember(
            $cacheKey,

            function () use (
                $userId,
                $dateFrom,
                $dateTo
            ) {

                $query = Workplan::query()

                    ->leftJoin(
                        'users',
                        'users.id',
                        '=',
                        'usr_work_plans.user_id'
                    )

                    ->leftJoin(
                        'usr_work_plan_change_requests as cr',

                        function ($join) {

                            $join->on(
                                'cr.work_plan_id',
                                '=',
                                'usr_work_plans.id'
                            )

                                ->whereRaw('
                                cr.id = (
                                    SELECT MAX(id)
                                    FROM usr_work_plan_change_requests
                                    WHERE work_plan_id =
                                    usr_work_plans.id
                                )
                            ');
                        }
                    );

                // User Hierarchy Scope

                UserHierarchy::applyUserScope(
                    $query,
                    'users'
                );

                // Select

                $query->select(
                    'usr_work_plans.*',
                    'users.user_name',
                    'users.email as user_email',
                    'cr.id        as cr_id',
                    'cr.status    as cr_status',
                    'cr.old_state as cr_old_state',
                    'cr.old_city  as cr_old_city',
                    'cr.old_date  as cr_old_date',
                    'cr.new_state as cr_new_state',
                    'cr.new_city  as cr_new_city',
                    'cr.new_date  as cr_new_date',
                    'cr.reason    as cr_reason'
                )->where(
                    'usr_work_plans.user_id',
                    $userId
                );

                // Date Filter
                if ($dateFrom && $dateTo) {
                    $query->whereBetween(
                        'usr_work_plans.date',
                        [$dateFrom, $dateTo]
                    );
                }

                // Response

                return $query->orderByDesc(
                    'usr_work_plans.date'
                )->get()
                    ->map(fn($row) => [
                        'id' => $row->id,
                        'user_id' => $row->user_id,
                        'user_name' => $row->user_name,
                        'user_email' => $row->user_email,
                        'state' => $row->state,
                        'city' => $row->city,
                        'date' => $row->date,
                        'change_request' => $row->cr_id
                            ? [
                                'id' => $row->cr_id,
                                'status' => $row->cr_status,
                                'old_state' => $row->cr_old_state,
                                'old_city' => $row->cr_old_city,
                                'old_date' => $row->cr_old_date,
                                'new_state' => $row->cr_new_state,
                                'new_city' => $row->cr_new_city,
                                'new_date' => $row->cr_new_date,
                                'reason' => $row->cr_reason,
                            ]
                            : null,
                    ]);
            }
        );

        return [
            'data' => $data,
            'message' => $data->isEmpty() ? 'No data found' : 'Success',
            'meta' => [],
        ];
    }

    // ─── Create ──────────────────────────────────────────────────────────────
    public function create($data)
    {
        try {
            $data['created_by'] = auth()->id();

            $workplan = Workplan::create($data);

            $this->cache->flushPrefix('workplan_agent_' . $workplan->user_id);
            $this->cache->flushPrefix('workplan_summary');

            app(WorkplanNotifiaction::class)->create($workplan);

            return $workplan;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    public function getUserWorkPlans($userId, $perPage = 10)
    {
        $plans = WorkPlan::with([
            'agent:id,user_name,email',
            'changeRequests'
        ])
            ->where('user_id', $userId)
            ->orderBy('date', 'asc')
            ->paginate($perPage);

        // Transform data
        $plans->getCollection()->transform(function ($plan) {
            return [
                'id' => $plan->id,
                'user_id' => $plan->user_id,
                'state' => $plan->state,
                'city' => $plan->city,
                'date' => $plan->date,
                'created_by' => $plan->created_by,

                'agent' => [
                    'name' => $plan->agent->user_name ?? null,
                    'email' => $plan->agent->email ?? null,
                ],

                'changeRequests' => $plan->changeRequests->map(function ($req) {
                    return [
                        'id' => $req->id,
                        'status' => $req->status,
                        'oldState' => $req->old_state,
                        'oldCity' => $req->old_city,
                        'newState' => $req->new_state,
                        'newCity' => $req->new_city,
                        'reason' => $req->reason,
                    ];
                })->values(),
            ];
        });

        return $plans;
    }
    public function getAppUserWorkPlans($request)
    {
        try {
            $page = $request->page ?? 1;
            $limit = $request->limit ?? 10;

            $query = WorkPlan::query()
                ->with(['agent:id,user_name,email', 'changeRequests'])
                ->where('user_id', auth()->id())
                ->orderBy('date', 'asc');

            $filters = $request->filter ?? [];

            //  SEARCH FILTER
            if (!empty($filters['search'])) {
                $search = $filters['search'];

                $query->where(function ($q) use ($search) {
                    $q->where('state', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('date', 'like', "%{$search}%")

                        //  search in agent relation
                        ->orWhereHas('agent', function ($q2) use ($search) {
                            $q2->where('user_name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            }

            //  DATE RANGE FILTER
            if (!empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to'])) {
                $from = $filters['dateRange']['from'];
                $to = $filters['dateRange']['to'];

                $query->whereBetween('date', [$from, $to]);
            }

            $total = $query->count();

            $plans = $query->skip(($page - 1) * $limit)
                ->take($limit)
                ->get()
                ->map(function ($plan) {
                    return [
                        'id' => $plan->id,
                        'user_id' => $plan->user_id,
                        'state' => $plan->state,
                        'city' => $plan->city,
                        'date' => $plan->date,
                        'created_by' => $plan->created_by,

                        'agent' => [
                            'name' => $plan->agent->user_name ?? null,
                            'email' => $plan->agent->email ?? null,
                        ],

                        'changeRequests' => $plan->changeRequests->map(function ($req) {
                            return [
                                'id' => $req->id,
                                'status' => $req->status,
                                'oldState' => $req->old_state,
                                'oldCity' => $req->old_city,
                                'newState' => $req->new_state,
                                'newCity' => $req->new_city,
                                'reason' => $req->reason,
                            ];
                        })->values(),
                    ];
                });

            return [
                'status' => 'success',
                'message' => 'Work plan list',
                'data' => $plans,
                'meta' => [
                    'total' => $total,
                    'active_page' => (int) $page,
                    'limit' => (int) $limit,
                    'pages' => ceil($total / $limit),
                ],
            ];
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}
