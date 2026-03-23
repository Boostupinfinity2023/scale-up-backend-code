<?php

namespace App\Services\Activity;

use Illuminate\Support\Facades\DB;

class ActivityListService
{
    public function getActivities($request)
    {
        $limit = $request->input('limit', 10);
        $page  = $request->input('page', 1);
        $offset = ($page - 1) * $limit;

        /* ================= BASE QUERY ================= */
        $baseQuery = DB::table('activities as a')
            ->leftJoin('activity_dealers as ad', 'a.id', '=', 'ad.activity_id')
            ->leftJoin('companies as d', 'ad.dealer_id', '=', 'd.id');

        /* ================= FILTERS ================= */
        if (!empty($request->activity_type)) {
            $baseQuery->where('a.activity_type', $request->activity_type);
        }

        if (!empty($request->search)) {
            $search = $request->search;
            $baseQuery->where(function ($q) use ($search) {
                $q->where('a.customer_name', 'like', "%$search%")
                    ->orWhere('a.phone_number', 'like', "%$search%");
            });
        }

        /* ================= TOTAL COUNT ================= */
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
                'a.created_at',
                DB::raw('GROUP_CONCAT(DISTINCT d.owner_name) as dealers'),
                DB::raw('(SELECT COUNT(*) FROM activity_attendees at WHERE at.activity_id = a.id) as total_attendees'),

                // Label
                DB::raw("
                    CASE 
                        WHEN a.activity_type = 'meeting' THEN 'Meetings'
                        WHEN a.activity_type = 'expert_camp' THEN 'Ask The Expert Camp'
                        WHEN a.activity_type = 'milestone_celebration' THEN 'Milestone Celebration'
                        WHEN a.activity_type = 'green_certificate' THEN 'GO Green Certificate'
                    END as activity_label
                ")
            )
            ->groupBy('a.id')
            ->orderByDesc('a.id')
            ->offset($offset)
            ->limit($limit)
            ->get();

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
