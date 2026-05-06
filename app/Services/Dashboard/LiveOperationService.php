<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Facades\DB;

class LiveOperationService
{
    public function getLiveOperations()
    {
        return [
            'employees_live_location' => $this->employeesLiveLocation(),
            'today_followups'         => $this->todayFollowups(),
            'recent_notifications'    => $this->recentNotifications(),
            'workplan_change_requests' => $this->workPlanChanges(),
        ];
    }

    private function employeesLiveLocation()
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

    private function todayFollowups()
    {
        return DB::table('visit_schedules as v')
            ->join('users as u', 'u.id', '=', 'v.user_id')
            ->select('u.user_name', 'v.reference_type', 'v.visit_type', 'v.location', 'v.followup_date_from', 'v.priority')
            ->whereDate('v.followup_date_from', today())
            ->get();
    }

    private function recentNotifications()
    {
        return DB::table('notifications')
            ->select('title', 'message', 'priority', 'created_at')
            ->latest()
            ->limit(10)
            ->get();
    }

    private function workPlanChanges()
    {
        return DB::table('usr_work_plan_change_requests as w')
            ->join('users as u', 'u.id', '=', 'w.user_id')
            ->select('u.user_name', 'w.old_city', 'w.new_city', 'w.new_date', 'w.status')
            ->orderBy('w.created_at', 'desc') // explicitly define table
            ->limit(10)
            ->get();
    }
}
