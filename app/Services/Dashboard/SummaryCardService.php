<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Facades\DB;

class SummaryCardService
{
    /**
     * @param array|null $scopedUserIds
     * Null = all users (super-admin).
     * @param array $filters Optional keys: start, end
     */
    public function getCards($scopedUserIds, array $filters = [])
    {
        $start = $filters['start'] ?? now()->startOfMonth()->toDateString();
        $end   = $filters['end'] ?? now()->endOfMonth()->toDateString();

        // Total Employees
        $totalEmployees = DB::table('users')
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->when($scopedUserIds !== null, fn($q) =>
                $q->whereIn('id', $scopedUserIds)
            )
            ->count();

        // Total Dealers
        $totalDealers = DB::table('companies')
            ->where('company_type', 'Dealer')
            ->where('status', 'active')
            ->count();

        // Total Architects
        $totalArchitects = DB::table('companies')
            ->where('company_type', 'Architect')
            ->where('status', 'active')
            ->count();

        // Total Masons
        $totalMasons = DB::table('companies')
            ->where('company_type', 'Mason')
            ->where('status', 'active')
            ->count();


        // ==========================================
        // DATE-WISE COUNTS
        // ==========================================

        // Total Leads
        $totalLeads = DB::table('leads')
            ->whereBetween(DB::raw('DATE(created_at)'), [$start, $end])
            ->when($scopedUserIds !== null, fn($q) =>
                $q->whereIn('agent_id', $scopedUserIds)
            )
            ->count();


        // Total Visits
        $totalVisits = DB::table('visit_schedules')
            ->whereBetween(DB::raw('DATE(created_at)'), [$start, $end])
            ->where('visit_type', 'Visit')
            ->when($scopedUserIds !== null, fn($q) =>
                $q->whereIn('user_id', $scopedUserIds)
            )
            ->count();


        // Total Revisits
        $totalRevisits = DB::table('visit_schedules')
            ->whereBetween(DB::raw('DATE(created_at)'), [$start, $end])
            ->where('visit_type', 'Re-Visit')
            ->when($scopedUserIds !== null, fn($q) =>
                $q->whereIn('user_id', $scopedUserIds)
            )
            ->count();

        $activities = DB::table('activities')
            ->whereBetween(DB::raw('DATE(created_at)'), [$start, $end])
            ->when($scopedUserIds !== null, fn($q) =>
                $q->whereIn('created_by', $scopedUserIds)
            );

        // Milestone
        $milestone = (clone $activities)
            ->where('activity_type', 'milestone')
            ->count();

        // Go Green
        $goGreen = (clone $activities)
            ->where('activity_type', 'green_certificate')
            ->count();

        // Ask the Expert
        $askTheExpert = (clone $activities)
            ->where('activity_type', 'expert_camp')
            ->count();

        // RIM Test
        $rimTest = (clone $activities)
            ->where('activity_type', 'rim_test')
            ->count();

        // Weight Test
        $weightTest = (clone $activities)
            ->where('activity_type', 'weight_test')
            ->count();

        return [

            // Overall Counts
            'total_employees'  => $totalEmployees,
            'total_dealers'    => $totalDealers,
            'total_architects' => $totalArchitects,
            'total_masons'     => $totalMasons,

            // Date-wise Counts
            'total_leads'      => $totalLeads,
            'total_visits'     => $totalVisits,
            'total_revisits'   => $totalRevisits,

            // Activities
            'milestone'        => $milestone,
            'go_green'         => $goGreen,
            'ask_the_expert'   => $askTheExpert,
            'rim_test'         => $rimTest,
            'weight_test'      => $weightTest,
        ];
    }
}
