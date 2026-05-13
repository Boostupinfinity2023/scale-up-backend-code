<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Facades\DB;

class PerformanceService
{
    public function getPerformanceData($scopedUserIds)
    {
        return [
            'top_performers' => $this->topPerformers($scopedUserIds),
            'lead_source_performance' => $this->leadSourcePerformance($scopedUserIds),
        ];
    }

    private function topPerformers($scopedUserIds)
    {
        $month = now()->month;
        $year = now()->year;

        return DB::table('users as u')
            ->leftJoin('leads as l', function ($join) use ($month, $year) {
                $join->on('l.agent_id', '=', 'u.id')
                    ->whereMonth('l.created_at', $month)
                    ->whereYear('l.created_at', $year);
            })
            ->leftJoin('visit_schedules as v', function ($join) use ($month, $year) {
                $join->on('v.user_id', '=', 'u.id')
                    ->whereMonth('v.created_at', $month)
                    ->whereYear('v.created_at', $year);
            })
            ->leftJoin('dealer_order as d', function ($join) use ($month, $year) {
                $join->on('d.created_by', '=', 'u.id')
                    ->whereMonth('d.created_at', $month)
                    ->whereYear('d.created_at', $year);
            })
            ->select(
                'u.id',
                'u.user_name',
                DB::raw('COUNT(DISTINCT l.id) as leads_added'),
                DB::raw('COUNT(DISTINCT v.id) as visits_done')
            )
            ->whereNull('u.deleted_at')
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('u.id', $scopedUserIds))
            ->groupBy('u.id', 'u.user_name')
            ->orderByDesc('visits_done')
            ->orderByDesc('leads_added')
            ->limit(10)
            ->get();
    }

    private function leadSourcePerformance($scopedUserIds)
    {
        return DB::table('leads')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->when($scopedUserIds !== null, fn($q) => $q->whereIn('agent_id', $scopedUserIds))
            ->select('lead_source_type', DB::raw('COUNT(*) as total'))
            ->groupBy('lead_source_type')
            ->get();
    }
}
