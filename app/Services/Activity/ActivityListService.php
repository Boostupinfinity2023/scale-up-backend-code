<?php

namespace App\Services\Activity;

use Illuminate\Support\Facades\DB;
use App\Traits\UserHierarchy;

class ActivityListService
{
    public function getActivities($request)
    {
        $limit = $request->input('limit', 10);
        $page = $request->input('page', 1);
        $offset = ($page - 1) * $limit;

        /* ================= FILTER ================= */
        $filters = $request->input('filter', []);

        $activityType = $filters['activity_type'] ?? $request->activity_type ?? null;
        $search = $filters['search'] ?? $request->search ?? null;

        /* ================= BASE QUERY ================= */
        $baseQuery = DB::table('activities as a')
            ->leftJoin('users as u', 'a.created_by', '=', 'u.id')
            ->leftJoin('companies as bp', 'a.bill_paid_by_id', '=', 'bp.id');

        $baseQuery = UserHierarchy::applyUserScope(
            $baseQuery,
            'u'
        );

        /* ================= APPLY FILTER ================= */
        if (!empty($activityType)) {
            $baseQuery->where('a.activity_type', $activityType);
        }

        if (!empty($search)) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('a.customer_name', 'like', "%$search%")
                    ->orWhere('a.phone_number', 'like', "%$search%")
                    ->orWhere('a.meeting_title', 'like', "%$search%");
            });
        }

        if (!empty($filters['created_by'])) {
            $createdById = $filters['created_by'];
            $baseQuery->where('a.created_by', $createdById);
        }

        if (!empty($filters['state'])) {
            $state = $filters['state'];
            $baseQuery->where('a.state', $state);
        }

        if (!empty($filters['city'])) {
            $city = $filters['city'];
            $baseQuery->where('a.city', $city);
        }

        if (!empty($filters['meeting_date'])) {
            $meetingDate = $filters['meeting_date'];
            $baseQuery->whereDate('a.meeting_date', $meetingDate);
        }

        /* ================= TOTAL ================= */
        $total = (clone $baseQuery)
            ->select(DB::raw('COUNT(DISTINCT a.id) as total'))
            ->value('total');

        /* ================= FETCH DATA ================= */
        $activities = $baseQuery
            ->select(
                'a.id',
                'a.activity_type',
                'a.customer_name',
                'a.phone_number',
                'a.meeting_title',
                'a.meeting_date',
                'a.cost',
                'a.billing_amount',
                'a.bill_paid_by',
                'a.created_at',
                'u.user_name as created_by',
                'bp.owner_name as bill_paid_by_name',

                // attendees count
                DB::raw("(SELECT COUNT(*) FROM activity_attendees at WHERE at.activity_id = a.id) as attendees")
            )
            ->orderByDesc('a.id')
            ->offset($offset)
            ->limit($limit)
            ->get();


        $meetingIds = $activities
            ->where('activity_type', 'meeting')
            ->pluck('id')
            ->toArray();

        $dealersGrouped = [];
        if (!empty($meetingIds)) {
            $dealers = DB::table('activity_dealers as ad')
                ->leftJoin('companies as du', 'ad.dealer_id', '=', 'du.id')
                ->select(
                    'ad.activity_id',
                    'ad.dealer_id',
                    'ad.created_at',
                    'du.owner_name as dealer_name',
                )
                ->whereIn('ad.activity_id', $meetingIds)
                ->get();

            // Group by activity_id
            foreach ($dealers as $dealer) {
                $dealersGrouped[$dealer->activity_id][] = $dealer;
            }
        }

        /* ================= FORMAT DATA ================= */
        $activities = $activities->map(function ($item) use ($dealersGrouped) {

            $dealersPreview = null;
            if ($item->activity_type === 'meeting') {
                $allDealers = $dealersGrouped[$item->id] ?? [];
                $totalDealers = count($allDealers);
                $visibleDealers = array_slice($allDealers, 0, 10);

                $dealersPreview = [
                    'total' => $totalDealers,
                    'more' => max(0, $totalDealers - 10),  // count for "+N more"
                    'dealers' => array_map(fn($d) => [
                        'dealer_id' => $d->dealer_id,
                        'dealer_name' => $d->dealer_name,
                        'created_at' => $d->created_at,
                    ], $visibleDealers),
                ];
            }



            switch ($item->activity_type) {
                case 'meeting':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'Meetings',
                        'title' => $item->meeting_title,
                        'date' => $item->meeting_date,
                        'billing_amount' => $item->billing_amount,
                        'bill_paid_by' => $item->bill_paid_by,
                        'bill_paid_by_name' => $item->bill_paid_by_name,
                        'attendees' => $item->attendees,
                        'dealers' => $dealersPreview,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                case 'expert_camp':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'Ask The Expert Camp',
                        'attendees' => $item->attendees,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                case 'milestone':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'Milestone Celebration',
                        'customer_name' => $item->customer_name,
                        'phone' => $item->phone_number,
                        'cost' => $item->cost,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                case 'green_certificate':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'GO Green Certificate',
                        'customer_name' => $item->customer_name,
                        'phone' => $item->phone_number,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                default:
                    return (array) $item;
            }
        });

        /* ================= RESPONSE ================= */
        return [
            'status' => 'success',
            'message' => 'list',
            'data' => $activities,
            'meta' => [
                'total' => (int) $total,
                'active_page' => (int) $page,
                'limit' => (int) $limit,
                'pages' => $limit > 0 ? (int) ceil($total / $limit) : 0
            ]
        ];
    }
    public function getActivitiesApp($request)
    {
        $limit = $request->input('limit', 10);
        $page = $request->input('page', 1);
        $offset = ($page - 1) * $limit;

        /* ================= FILTER ================= */
        $filters = $request->input('filter', []);

        $activityType = $filters['activity_type'] ?? $request->activity_type ?? null;
        $search = $filters['search'] ?? $request->search ?? null;

        /* ================= BASE QUERY ================= */
        $baseQuery = DB::table('activities as a')
            ->leftJoin('users as u', 'a.created_by', '=', 'u.id');

        /* ================= APPLY FILTER ================= */
        if (!empty($activityType)) {
            $baseQuery->where('a.activity_type', $activityType);
        }

        $baseQuery->where('a.created_by', auth()->id());

        if (!empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to'])) {
            $from = $filters['dateRange']['from'];
            $to = $filters['dateRange']['to'];

            $baseQuery->where(function ($q) use ($from, $to) {
                $q->whereBetween(DB::raw('DATE(a.meeting_date)'), [$from, $to])
                    ->orWhereBetween(DB::raw('DATE(a.created_at)'), [$from, $to]);
            });
        }
        if (!empty($search)) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('a.customer_name', 'like', "%$search%")
                    ->orWhere('a.phone_number', 'like', "%$search%")
                    ->orWhere('a.meeting_title', 'like', "%$search%");
            });
        }
        /* ================= TOTAL ================= */
        $total = (clone $baseQuery)
            ->select(DB::raw('COUNT(DISTINCT a.id) as total'))
            ->value('total');

        /* ================= FETCH DATA ================= */
        $activities = $baseQuery
            ->select(
                'a.id',
                'a.activity_type',
                'a.customer_name',
                'a.phone_number',
                'a.meeting_title',
                'a.meeting_date',
                'a.cost',
                'a.billing_amount',
                'a.created_at',
                'u.user_name as created_by',

                // attendees count
                DB::raw("(SELECT COUNT(*) FROM activity_attendees at WHERE at.activity_id = a.id) as attendees")
            )
            ->orderByDesc('a.id')
            ->offset($offset)
            ->limit($limit)
            ->get();

        /* ================= FORMAT DATA ================= */
        $activities = $activities->map(function ($item) {

            switch ($item->activity_type) {

                case 'meeting':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'Meetings',
                        'title' => $item->meeting_title,
                        'date' => $item->meeting_date,
                        'billing_amount' => $item->billing_amount,
                        'attendees' => $item->attendees,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                case 'expert_camp':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'Ask The Expert Camp',
                        'attendees' => $item->attendees,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                case 'milestone':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'Milestone Celebration',
                        'customer_name' => $item->customer_name,
                        'phone' => $item->phone_number,
                        'cost' => $item->cost,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                case 'green_certificate':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'GO Green Certificate',
                        'customer_name' => $item->customer_name,
                        'phone' => $item->phone_number,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                default:
                    return (array) $item;
            }
        });

        /* ================= RESPONSE ================= */
        return [
            'status' => 'success',
            'message' => 'list',
            'data' => $activities,
            'meta' => [
                'total' => (int) $total,
                'active_page' => (int) $page,
                'limit' => (int) $limit,
                'pages' => $limit > 0 ? (int) ceil($total / $limit) : 0
            ]
        ];
    }
}
