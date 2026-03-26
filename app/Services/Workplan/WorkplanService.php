<?php

namespace App\Services\Workplan;

use App\Models\Workplan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class WorkplanService
{

    private const CACHE_TTL = 300; // 5 minutes

    public function index($request)
    {
        $query = Workplan::query()
            ->leftJoin('users', 'users.id', '=', 'usr_work_plans.user_id')
            ->select(
                'usr_work_plans.user_id',
                'users.user_name',
                'users.email as user_email',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed'),
                DB::raw('MAX(usr_work_plans.date) as last_date'),
                DB::raw('GROUP_CONCAT(DISTINCT usr_work_plans.city) as cities'),
                DB::raw('GROUP_CONCAT(DISTINCT usr_work_plans.state) as states')
            )
            ->groupBy('usr_work_plans.user_id', 'users.user_name', 'users.email');

        // Date range filter (critical for month-based queries)
        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->whereBetween('usr_work_plans.date', [
                $request->date_from,
                $request->date_to
            ]);
        }

        if ($request->filled('state')) {
            $query->where('usr_work_plans.state', $request->state);
        }

        if ($request->filled('city')) {
            $query->where('usr_work_plans.city', $request->city);
        }

        // Paginate agents, not plans
        $result = $query->paginate($request->limit ?? 20);

        return [
            'data' => $result->items(),
            'meta' => [
                'total'       => $result->total(),
                'active_page' => $result->currentPage(),
                'limit'       => $result->perPage(),
                'pages'       => $result->lastPage(),
            ]
        ];
    }

    public function groupedSummary($request)
    {
        $filter = $request->input('filter', []);
        $page   = $request->input('page', 1);
        $limit  = $request->input('limit', 20);

        // Parse date range from filter object
        $dateFrom = isset($filter['date']['start'])
            ? date('Y-m-d', strtotime($filter['date']['start']))
            : null;
        $dateTo = isset($filter['date']['end'])
            ? date('Y-m-d', strtotime($filter['date']['end']))
            : null;

        // Build a stable, unique cache key from all filter params
        $cacheKey = $this->buildCacheKey('workplan_summary', [
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
            'state'     => $filter['state'] ?? null,
            'city'      => $filter['city'] ?? null,
            'user_id'   => $filter['user_id'] ?? null,
            'page'      => $page,
            'limit'     => $limit,
        ]);

        $data = Cache::remember($cacheKey, self::CACHE_TTL, function () use (
            $filter,
            $dateFrom,
            $dateTo,
            $page,
            $limit
        ) {
            $query = Workplan::query()
                ->leftJoin('users', 'users.id', '=', 'usr_work_plans.user_id')
                ->select(
                    'usr_work_plans.user_id',
                    'users.user_name',
                    'users.email as user_email',
                    DB::raw('COUNT(*) as total'),
                    DB::raw('MAX(usr_work_plans.date) as last_date'),
                    DB::raw('GROUP_CONCAT(DISTINCT usr_work_plans.city ORDER BY usr_work_plans.city SEPARATOR ",") as cities'),
                    DB::raw('GROUP_CONCAT(DISTINCT usr_work_plans.state ORDER BY usr_work_plans.state SEPARATOR ",") as states')
                )
                ->groupBy('usr_work_plans.user_id', 'users.user_name', 'users.email');

            if ($dateFrom && $dateTo) {
                $query->whereBetween('usr_work_plans.date', [$dateFrom, $dateTo]);
            }
            if (!empty($filter['state'])) {
                $query->where('usr_work_plans.state', $filter['state']);
            }
            if (!empty($filter['city'])) {
                $query->where('usr_work_plans.city', $filter['city']);
            }
            if (!empty($filter['user_id'])) {
                $query->where('usr_work_plans.user_id', $filter['user_id']);
            }

            $result = $query->orderByDesc('total')->paginate($limit, ['*'], 'page', $page);

            return [
                'data' => collect($result->items())->map(fn($row) => [
                    'user_id'    => $row->user_id,
                    'user_name'  => $row->user_name,
                    'user_email' => $row->user_email,
                    'total'      => (int) $row->total,
                    'lastDate'  => $row->last_date,
                    'cities'     => $row->cities ? explode(',', $row->cities) : [],
                    'states'     => $row->states ? explode(',', $row->states) : [],
                ]),
                'meta' => [
                    'total'       => $result->total(),
                    'active_page' => $result->currentPage(),
                    'limit'       => $result->perPage(),
                    'pages'       => $result->lastPage(),
                ],
            ];
        });

        return [
            'data' => $data['data'],
            'message' => 'No data found',
            'meta' => $data['meta'],
        ];
    }


    public function agentPlans(Request $request, int $userId)
    {
        $filter   = $request->input('filter', []);
        $dateFrom = isset($filter['date']['start'])
            ? date('Y-m-d', strtotime($filter['date']['start']))
            : null;
        $dateTo = isset($filter['date']['end'])
            ? date('Y-m-d', strtotime($filter['date']['end']))
            : null;

        $cacheKey = $this->buildCacheKey("workplan_agent_{$userId}", [
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
        ]);

        $data = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($userId, $dateFrom, $dateTo) {
            $query = Workplan::query()
                ->leftJoin('users', 'users.id', '=', 'usr_work_plans.user_id')
                ->select(
                    'usr_work_plans.*',
                    'users.user_name',
                    'users.email as user_email'
                )
                ->where('usr_work_plans.user_id', $userId);

            if ($dateFrom && $dateTo) {
                $query->whereBetween('usr_work_plans.date', [$dateFrom, $dateTo]);
            }

            return $query->orderByDesc('usr_work_plans.date')->get();
        });

        return [
            'data' => $data,
            'message' => 'No data found',
            'meta' => []
        ];
    }

    public function create($data)
    {
        try {
            $data['created_by'] = auth()->id();
            $workplan = Workplan::create($data);

            $this->invalidateUserCache($workplan->user_id);
            // dispatch(fn() => $this->agentPlans($data, $workplan->user_id))->afterResponse();

            return $workplan;
        } catch (\Exception $e) {
            throw $e;
        }
    }


    private function invalidateUserCache(int $userId): void
    {
        // Store all generated keys in a registry so we can delete them later
        $registry = Cache::get('workplan_cache_registry', []);

        foreach ($registry as $key) {
            Cache::forget($key);
        }

        // Clear the registry too
        Cache::forget('workplan_cache_registry');
    }

    // Update buildCacheKey to register every key it creates
    private function buildCacheKey(string $prefix, array $params): string
    {
        ksort($params);
        $key = $prefix . ':' . md5(json_encode($params));

        // Register this key for later invalidation
        $registry = Cache::get('workplan_cache_registry', []);
        if (!in_array($key, $registry)) {
            $registry[] = $key;
            Cache::put('workplan_cache_registry', $registry, 3600);
        }

        return $key;
    }
}
