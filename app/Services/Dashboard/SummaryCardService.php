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

        $totalLeads = DB::table('leads')->count();

        $newLeadsToday = DB::table('leads')
            ->whereDate('created_at', today())
            ->count();

        $scheduledVisitsToday = DB::table('visit_schedules')
            ->whereDate('followup_date_from', today())
            ->count();

        $pendingVisits = DB::table('visit_schedules')
            ->whereDate('followup_date_from', '<', today())
            ->count();

        $dealerOrdersMonth = DB::table('dealer_order')
            ->whereMonth('created_at', now()->month)
            ->count();

        $expenseMonth = DB::table('cmp_expense')
            ->whereMonth('created_at', now()->month)
            ->where('status', 'Approved')
            ->sum('price');

        $leaveApplications = DB::table('usr_leaves')
            ->whereMonth('created_at', now()->month)
            ->count();

        $totalLeadDemand = DB::table('leads')->sum('deal_quantity');
        $totalDealerDemand = DB::table('dealer_order')->sum('deal_quantity');

        return [
            'total_employees'      => $totalEmployees,
            'present_today'        => $presentToday,
            'absent_today'         => $totalEmployees - $presentToday,
            'total_leads'          => $totalLeads,
            'new_leads_today'      => $newLeadsToday,
            'scheduled_visits'     => $scheduledVisitsToday,
            'pending_visits'       => $pendingVisits,
            'dealer_orders_month'  => $dealerOrdersMonth,
            'expense_month'        => $expenseMonth,
            'leave_applications'   => $leaveApplications,
            'lead_demand_qty'      => $totalLeadDemand,
            'order_demand_qty'     => $totalDealerDemand
        ];
    }
}
