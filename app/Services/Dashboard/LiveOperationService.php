<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Facades\DB;

class LiveOperationService
{
    public function getLiveOperations($scopedUserIds)
    {
        return [
            'employees_live_location' => $this->employeesLiveLocation($scopedUserIds),
            'today_followups'         => $this->todayFollowups($scopedUserIds),
            'recent_notifications'    => [],
            'workplan_change_requests' => $this->workPlanChanges($scopedUserIds),
        ];
    }

    private function employeesLiveLocation($scopedUserIds)
    {
        $latestLocations = DB::table('user_locations as ul1')
            ->join(
                DB::raw('(SELECT user_id, MAX(created_at) as max_created_at 
                      FROM user_locations 
                      GROUP BY user_id) as ul2'),
                function ($join) {
                    $join->on('ul1.user_id', '=', 'ul2.user_id')
                        ->on('ul1.created_at', '=', 'ul2.max_created_at');
                }
            )
            ->join('users as u', 'u.id', '=', 'ul1.user_id')
            ->whereDate('ul1.created_at', today())
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('ul1.user_id', $scopedUserIds))
            ->select(
                'u.id',
                'u.user_name',
                'ul1.latitude',
                'ul1.longitude',
                'ul1.created_at'
            )
            ->orderBy('ul1.created_at', 'desc')
            ->limit(15)
            ->get();

        return $latestLocations;
    }

    private function todayFollowups($scopedUserIds)
    {
        return DB::table('visit_schedules as v')
            ->join('users as u', 'u.id', '=', 'v.user_id')
            ->select('u.user_name', 'v.reference_type', 'v.visit_type', 'v.location', 'v.followup_date_from', 'v.priority')
            ->whereDate('v.followup_date_from', today())
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('v.user_id', $scopedUserIds))
            ->get();
    }

    private function recentNotifications($scopedUserIds)
    {
        return DB::table('notifications')
            ->select('title', 'message', 'priority', 'created_at')
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('user_id', $scopedUserIds))
            ->latest()
            ->limit(10)
            ->get();
    }

    private function workPlanChanges($scopedUserIds)
    {
        return DB::table('usr_work_plan_change_requests as w')
            ->join('users as u', 'u.id', '=', 'w.user_id')
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('w.user_id', $scopedUserIds))
            ->select('u.user_name', 'w.old_city', 'w.new_city', 'w.new_date', 'w.status')
            ->orderBy('w.created_at', 'desc')
            ->limit(10)
            ->get();
    }
}
