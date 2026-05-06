<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Facades\DB;

class SummaryCardService
{
    public function getCards()
    {
        $totalEmployees = DB::table('users')
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->count();

        $presentToday = DB::table('attendance_sheet')
            ->whereDate('clockIn', today())
            ->distinct('usr_id')
            ->count('usr_id');

        $totalLeads = DB::table('leads')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $newLeadsToday = DB::table('leads')
            ->whereDate('created_at', today())
            ->count();

        $newVisitsMonth = DB::table('visit_schedules')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $newVisitsToday = DB::table('visit_schedules')
            ->whereDate('created_at', today())
            ->count();

        $dealerOrdersMonth = DB::table('dealer_order')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $newDealerToday = DB::table('dealer_order')
            ->whereDate('created_at', today())
            ->count();

        $leaveApplications = DB::table('usr_leaves')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $newLeaveToday = DB::table('usr_leaves')
            ->whereDate('created_at', today())
            ->count();

        return [
            'total_employees'      => $totalEmployees,
            'present_today'        => $presentToday,
            'absent_today'         => $totalEmployees - $presentToday,
            'total_leads'          => $totalLeads,
            'new_leads_today'      => $newLeadsToday,
            'scheduled_visits'     => $newVisitsMonth,
            'new_visits_today'     => $newVisitsToday,
            'dealer_orders_month'  => $dealerOrdersMonth,
            'new_dealer_today'     => $newDealerToday,
            'leave_applications'   => $leaveApplications,
            'new_leave_today'      => $newLeaveToday,
        ];
    }
}
