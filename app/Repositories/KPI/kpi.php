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


        $baseQuery = DB::table('users');

        $baseQuery = UserHierarchy::applyUserScope(
            $baseQuery,
            'users'
        );
        $totalEmployees = (clone $baseQuery)
            ->where('status', 'active')
            ->distinct('id')
            ->count('id');

        $activeWorkforce = (clone $baseQuery)
            ->where('status', 'active')
            ->distinct('id')
            ->count('id');

        $presentToday = (clone $baseQuery)
            ->join('attendance_sheet', 'users.id', '=', 'attendance_sheet.usr_id')
            ->whereDate('attendance_sheet.created_at', $today)
            ->whereNotNull('attendance_sheet.clockIn')
            ->distinct('users.id')
            ->count('users.id');

        $lateArrivals = (clone $baseQuery)
            ->join('attendance_sheet', 'users.id', '=', 'attendance_sheet.usr_id')
            ->whereBetween('attendance_sheet.created_at', [$last7Days, Carbon::now()])
            ->whereNotNull('attendance_sheet.clockIn')
            ->whereTime('attendance_sheet.clockIn', '>', $lateTime)
            ->distinct('users.id')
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

        $baseQuery = DB::table('leads')->leftJoin('users as assign_to', 'assign_to.id', '=', 'leads.agent_id');
        $loginUser = auth()->user();
        if ($loginUser->role_id != 5) {

        $baseQuery = UserHierarchy::applyUserScope(
            $baseQuery,
            'assign_to'
        );
    }

        $totalLeads = (clone $baseQuery)
            ->distinct('leads.id')
            ->count('leads.id');

        $activeLeads = (clone $baseQuery)
            ->whereNotIn('leads.lead_status', ['Won', 'Lost'])
            ->distinct('leads.id')
            ->count('leads.id');

        $convertedLeads = (clone $baseQuery)
            ->where('leads.call_status', 'converted')
            ->distinct('leads.id')
            ->count('leads.id');

        $currentMonthLead = (clone $baseQuery)
            ->whereBetween('leads.created_at', [
                $startOfMonth,
                $endOfMonth
            ])
            ->distinct('leads.id')
            ->count('leads.id');

        return [
            'totalLeads'      => $totalLeads,
            'activeLeads'     => $activeLeads,
            'converted'       => $convertedLeads,
            'currentMonthLead' => $currentMonthLead,
        ];
    }

    public function expenses()
    {
        $query = DB::table('cmp_expense')
            ->leftJoin('users', 'cmp_expense.add_by', '=', 'users.id');

        $query = UserHierarchy::applyUserScope($query, 'users');

        $totalExpenses = (clone $query)
            ->sum('cmp_expense.price');

        // Approved Expenses
        $approvedAmount = (clone $query)
            ->where('cmp_expense.status', 'Approved')
            ->sum('cmp_expense.price');

        // Pending Expenses
        $pendingAmount = (clone $query)
            ->where('cmp_expense.status', 'Recent')
            ->sum('cmp_expense.price');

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
