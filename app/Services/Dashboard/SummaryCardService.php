<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Facades\DB;

class SummaryCardService
{
    public function getCards($scopedUserIds)
    {
        $totalEmployees = DB::table('users')
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('id', $scopedUserIds))
            ->count();

        $presentToday = DB::table('attendance_sheet')
            ->whereDate('clockIn', today())
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('usr_id', $scopedUserIds))
            ->distinct('usr_id')
            ->count('usr_id');

        $totalLeads = DB::table('leads')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('agent_id', $scopedUserIds))
            ->count();

        $newLeadsToday = DB::table('leads')
            ->whereDate('created_at', today())
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('agent_id', $scopedUserIds))
            ->count();

        $newVisitsMonth = DB::table('visit_schedules')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('user_id', $scopedUserIds))
            ->count();

        $newVisitsToday = DB::table('visit_schedules')
            ->whereDate('created_at', today())
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('user_id', $scopedUserIds))
            ->count();

        $dealerOrdersMonth = DB::table('dealer_order')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('created_by', $scopedUserIds))
            ->count();

        $newDealerToday = DB::table('dealer_order')
            ->whereDate('created_at', today())
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('created_by', $scopedUserIds))
            ->count();

        $leaveApplications = DB::table('usr_leaves')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('user_id', $scopedUserIds))
            ->count();

        $newLeaveToday = DB::table('usr_leaves')
            ->whereDate('created_at', today())
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('user_id', $scopedUserIds))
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
