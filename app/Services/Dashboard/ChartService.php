<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Facades\DB;

class ChartService
{
    public function getCharts($scopedUserIds)
    {
        return [
            'lead_status_chart'       => $this->leadStatusChart($scopedUserIds),
            'lead_interest_chart'     => $this->leadInterestChart($scopedUserIds),
            'lead_last_7_days'        => $this->leadLast7Days($scopedUserIds),
            'visit_last_7_days'       => $this->visitLast7Days($scopedUserIds),
            'attendance_last_7_days'  => $this->attendanceChart($scopedUserIds),
            'expense_last_30_days'    => $this->expenseChart($scopedUserIds),
        ];
    }

    private function leadStatusChart($scopedUserIds)
    {
        $staus = ['open', 'won', 'lost'];
        $data = DB::table('leads')
            ->select('lead_status', DB::raw('COUNT(*) as total'))
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('agent_id', $scopedUserIds))
            ->groupBy('lead_status')
            ->get();

        // $formatArray = [];

        // foreach ($data as $value) {
        //     $formatArray[$value->lead_status] = $value->total;
        // }

        return $data;
    }

    private function leadInterestChart($scopedUserIds)
    {
        return DB::table('leads')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('agent_id', $scopedUserIds))
            ->select('client_interest', DB::raw('COUNT(*) as total'))
            ->groupBy('client_interest')
            ->get();
    }

    private function leadLast7Days($scopedUserIds)
    {
        return DB::table('leads')
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', now()->subDays(7))
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('agent_id', $scopedUserIds))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get();
    }

    private function visitLast7Days($scopedUserIds)
    {
        return DB::table('visit_schedules')
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', now()->subDays(7))
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('user_id', $scopedUserIds))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get();
    }

    private function attendanceChart($scopedUserIds)
    {
        return DB::table('attendance_sheet')
            ->select(DB::raw('DATE(clockIn) as date'), DB::raw('COUNT(DISTINCT usr_id) as total'))
            ->where('clockIn', '>=', now()->subDays(7))
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('usr_id', $scopedUserIds))
            ->groupBy(DB::raw('DATE(clockIn)'))
            ->get();
    }

    private function expenseChart($scopedUserIds)
    {
        return DB::table('cmp_expense')
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(price) as total'))
            ->where('created_at', '>=', now()->subDays(30))
            ->where('status', 'Approved')
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('add_by', $scopedUserIds))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get();
    }
}
