<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Facades\DB;

class ChartService
{
    public function getCharts()
    {
        return [
            'lead_status_chart'       => $this->leadStatusChart(),
            'lead_interest_chart'     => $this->leadInterestChart(),
            'lead_last_7_days'        => $this->leadLast7Days(),
            'visit_last_7_days'       => $this->visitLast7Days(),
            'attendance_last_7_days'  => $this->attendanceChart(),
            'expense_last_30_days'    => $this->expenseChart(),
        ];
    }

    private function leadStatusChart()
    {
        return DB::table('leads')
            ->select('lead_status', DB::raw('COUNT(*) as total'))
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->groupBy('lead_status')
            ->get();
    }

    private function leadInterestChart()
    {
        return DB::table('leads')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->select('client_interest', DB::raw('COUNT(*) as total'))
            ->groupBy('client_interest')
            ->get();
    }

    private function leadLast7Days()
    {
        return DB::table('leads')
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get();
    }

    private function visitLast7Days()
    {
        return DB::table('visit_schedules')
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get();
    }

    private function attendanceChart()
    {
        return DB::table('attendance_sheet')
            ->select(DB::raw('DATE(clockIn) as date'), DB::raw('COUNT(DISTINCT usr_id) as total'))
            ->where('clockIn', '>=', now()->subDays(7))
            ->groupBy(DB::raw('DATE(clockIn)'))
            ->get();
    }

    private function expenseChart()
    {
        return DB::table('cmp_expense')
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(price) as total'))
            ->where('created_at', '>=', now()->subDays(30))
            ->where('status', 'Approved')
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get();
    }
}
