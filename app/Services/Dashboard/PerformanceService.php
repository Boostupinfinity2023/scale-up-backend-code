<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Facades\DB;

class PerformanceService
{
    public function getPerformanceData()
    {
        return [
            'top_performers' => $this->topPerformers(),
            'lead_source_performance' => $this->leadSourcePerformance(),
        ];
    }

    private function topPerformers()
    {
        return DB::table('users as u')
            ->leftJoin('leads as l', 'l.agent_id', '=', 'u.id')
            ->leftJoin('visit_schedules as v', 'v.user_id', '=', 'u.id')
            ->leftJoin('dealer_order as d', 'd.created_by', '=', 'u.id')
            ->select(
                'u.id',
                'u.user_name',
                DB::raw('COUNT(DISTINCT l.id) as leads_added'),
                DB::raw('COUNT(DISTINCT v.id) as visits_done'),
                DB::raw('COUNT(DISTINCT d.id) as orders_done')
            )
            ->whereNull('u.deleted_at')
            ->groupBy('u.id', 'u.user_name')
            ->orderByDesc('orders_done')
            ->orderByDesc('visits_done')
            ->orderByDesc('leads_added')
            ->limit(10)
            ->get();
    }

    private function leadSourcePerformance()
    {
        return DB::table('leads')
            ->select('lead_source_type', DB::raw('COUNT(*) as total'))
            ->groupBy('lead_source_type')
            ->get();
    }
}
