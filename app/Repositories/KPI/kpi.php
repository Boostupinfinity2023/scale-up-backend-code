<?php

namespace App\Repositories\KPI;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Traits\UserHierarchy;

class kpi
{
    public function Attendance()
    {
        $today     = Carbon::today();
        $last7Days = Carbon::now()->subDays(7);
        $lateTime  = '10:15:00';
        $totalEmployees = DB::table('users')
            ->where('status', 'active')
            ->distinct('id')
            ->count('id');

        $activeWorkforce = DB::table('users')
            ->where('status', 'active')
            ->distinct('id')
            ->count('id');

        $presentToday = DB::table('attendance_sheet')
            ->whereDate('created_at', $today)
            ->whereNotNull('clockIn')
            ->distinct('usr_id')
            ->count('usr_id');

        $lateArrivals = DB::table('attendance_sheet')
            ->whereBetween('created_at', [$last7Days, Carbon::now()])
            ->whereNotNull('clockIn')
            ->whereTime('clockIn', '>', $lateTime)
            ->distinct('usr_id')
            ->count('usr_id');

        $absentToday = max($activeWorkforce - $presentToday, 0);

        $attendancePercentage = $activeWorkforce > 0
            ? round(($presentToday / $activeWorkforce) * 100, 1)
            : 0;

        return [
            'total_employees'        => $totalEmployees,
            'active_workforce'       => $activeWorkforce,
            'present_today'          => $presentToday,
            'attendance_percentage'  => $attendancePercentage,
            'late_arrivals_7_days'   => $lateArrivals,
            'absent_today'           => $absentToday,
        ];
    }

    public function users()
    {
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth   = Carbon::now()->endOfMonth();

        $baseQuery = DB::table('users');

        $baseQuery = UserHierarchy::applyUserScope(
            $baseQuery,
            'users'
        );

        // TOTAL USERS

        $totalUsers = (clone $baseQuery)
            ->distinct('users.id')
            ->count('users.id');

        // ACTIVE USERS

        $activeUsers = (clone $baseQuery)
            ->whereNull('users.deleted_at')
            ->where('users.status', 'active')
            ->distinct('users.id')
            ->count('users.id');

        // INACTIVE USERS

        $inactiveUsers = (clone $baseQuery)
            ->where('users.status', '!=', 'active')
            ->distinct('users.id')
            ->count('users.id');

        // NEW THIS MONTH

        $newThisMonth = (clone $baseQuery)
            ->whereBetween('users.created_at', [
                $startOfMonth,
                $endOfMonth
            ])
            ->distinct('users.id')
            ->count('users.id');

        return [
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'inactiveUsers' => $inactiveUsers,
            'newThisMonth' => $newThisMonth,
        ];
    }


    public function leads()
    {
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth   = Carbon::now()->endOfMonth();

        $totalLeads = DB::table('leads')
            ->distinct('id')
            ->count('id');

        $activeLeads = DB::table('leads')
            ->whereNotIn('lead_status', ['Won', 'Lost'])
            ->distinct('id')
            ->count('id');

        $convertedLeads = DB::table('leads')
            ->where('lead_status', 'Won')
            ->distinct('id')
            ->count('id');

        $coldLeadsThisMonth = DB::table('leads')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->distinct('id')
            ->count('id');

        return [
            'totalLeads'  => $totalLeads,
            'activeLeads' => $activeLeads,
            'converted'   => $convertedLeads,
            'courrntMonthLead'   => $coldLeadsThisMonth,
        ];
    }

    public function expenses()
    {
        $totalExpenses = DB::table('cmp_expense')
            ->sum('price');

        $approvedAmount = DB::table('cmp_expense')
            ->where('status', 'Approved')
            ->sum('price');

        $pendingAmount = DB::table('cmp_expense')
            ->where('status', 'Recent')
            ->sum('price');

        $budgetUsed = $totalExpenses > 0
            ? round(($approvedAmount / $totalExpenses) * 100, 1)
            : 0;

        return [
            'totalExpenses'   => round($totalExpenses, 2),
            'approvedAmount'  => round($approvedAmount, 2),
            'pendingAmount'   => round($pendingAmount, 2),
            'budgetUsed'      => $budgetUsed,
        ];
    }

    public function visits()
    {

        $totalVisits = DB::table('visit_schedules')
            ->distinct('id')
            ->count('id');

        $completedVisits = DB::table('visit_schedules')
            ->where('status', 5)
            ->distinct('id')
            ->count('id');

        $scheduledVisits = DB::table('visit_schedules')
            ->where('status', 4)
            ->distinct('id')
            ->count('id');

        $cancelledVisits = DB::table('visit_schedules')
            ->where('status', 7)
            ->distinct('id')
            ->count('id');

        return [
            'totalVisits'     => $totalVisits,
            'completed'       => $completedVisits,
            'scheduled'       => $scheduledVisits,
            'cancelled'       => $cancelledVisits,
        ];
    }
}
