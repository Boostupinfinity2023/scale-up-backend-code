<?php

namespace App\Services\Dashboard;

use App\Traits\UserHierarchy;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    protected $summaryCardService;
    protected $chartService;
    protected $liveOperationService;
    protected $performanceService;
    protected $financeService;

    public function __construct(
        SummaryCardService $summaryCardService,
        ChartService $chartService,
        LiveOperationService $liveOperationService,
        PerformanceService $performanceService,
        FinanceService $financeService
    ) {
        $this->summaryCardService = $summaryCardService;
        $this->chartService = $chartService;
        $this->liveOperationService = $liveOperationService;
        $this->performanceService = $performanceService;
        $this->financeService = $financeService;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Public entry points
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @param array $filters  Keys: zone, user_id, start, end
     */
    public function getAdminDashboard(array $filters = [])
    {
        $loginUser     = Auth()->user();
        $scopedUserIds = ($loginUser && $loginUser->role_id == 4)
            ? null
            : $this->getScopedUserIds();

        // Further narrow by zone / user_id filter
        $filteredIds = $this->applyFilters($scopedUserIds, $filters);

        $baseSummary = $this->summaryCardService->getCards($filteredIds, $filters);

        return [
            'summary_cards'       => $this->buildSalesSummaryCards($baseSummary),
            'team_overview'       => $this->buildTeamOverview($filteredIds, $filters),
            'monthly_performance' => $this->buildMonthlyPerformance($baseSummary),
            'charts'              => $this->chartService->getCharts($filteredIds),
            'live_operations'     => $this->liveOperationService->getLiveOperations($filteredIds),
            'performance'         => $this->performanceService->getPerformanceData($filteredIds),
            'finance'             => $this->financeService->getFinanceData($filteredIds),
        ];
    }

    /**
     * Returns zone list + user list available to the logged-in user.
     */
    public function getFilterOptions(): array
    {
        $loginUser     = Auth()->user();
        $scopedUserIds = ($loginUser && $loginUser->role_id == 4)
            ? null
            : $this->getScopedUserIds();

        $usersQuery = DB::table('users')
            ->select('id', 'user_name', 'zone', 'state')
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->whereNotIn('role_id', [5, 8]);

        if ($scopedUserIds !== null) {
            $usersQuery->whereIn('id', $scopedUserIds);
        }

        $users = $usersQuery->orderBy('state')->orderBy('zone')->orderBy('user_name')->get();

        $states = $users->pluck('state')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $zones = $users->pluck('zone')->filter()->unique()->sort()->values();

        return [
            'states' => $states,
            'zones' => $zones,
            'users' => $users->map(fn($u) => [
                'id'    => $u->id,
                'name'  => $u->user_name,
                'zone'  => $u->zone,
                'state' => $u->state,
            ])->values(),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Summary cards (top KPI tiles)
    // ─────────────────────────────────────────────────────────────────────────

   
    private function buildSalesSummaryCards(array $baseSummary): array
    {
        return [
            // Overall counts
            'total_employees'  => (int) ($baseSummary['total_employees'] ?? 0),
            'total_dealers'    => (int) ($baseSummary['total_dealers'] ?? 0),
            'architects'       => (int) ($baseSummary['total_architects'] ?? 0),
            'masons'           => (int) ($baseSummary['total_masons'] ?? 0),

            // Date-wise counts
            'total_leads'      => (int) ($baseSummary['total_leads'] ?? 0),
            'total_visits'     => (int) ($baseSummary['total_visits'] ?? 0),
            'revisits'         => (int) ($baseSummary['total_revisits'] ?? 0),

            // Activities
            'milestone'        => (int) ($baseSummary['milestone'] ?? 0),
            'go_green'         => (int) ($baseSummary['go_green'] ?? 0),
            'ask_the_expert'   => (int) ($baseSummary['ask_the_expert'] ?? 0),
            'rim_test'         => (int) ($baseSummary['rim_test'] ?? 0),
            'weight_test'      => (int) ($baseSummary['weight_test'] ?? 0),
        ];
    }


    private function buildMonthlyPerformance(array $baseSummary): array
    {
        $leadTotal  = (int) ($baseSummary['total_leads'] ?? 0);
        $visitTotal = (int) ($baseSummary['scheduled_visits'] ?? 0);

        return [
            'lead' => [
                ['label' => 'Open',     'value' => max(0, (int) round($leadTotal * 0.42))],
                ['label' => 'Lost',     'value' => max(0, (int) round($leadTotal * 0.18))],
                ['label' => 'Won',      'value' => max(0, (int) round($leadTotal * 0.24))],
                ['label' => 'Total',    'value' => max(0, $leadTotal)],
                ['label' => 'Won Vol',  'value' => max(0, (int) round($leadTotal * 0.14))],
                ['label' => 'Deal Vol', 'value' => max(0, (int) round($visitTotal * 0.5))],
                ['label' => 'Visit',    'value' => max(0, $visitTotal)],
                ['label' => 'Revisit',  'value' => max(0, (int) round($visitTotal * 0.32))],
            ],
            'activities' => [
                'Meetings'       => max(0, (int) round($visitTotal * 0.28)),
                'Initiatives'    => max(0, (int) round($visitTotal * 0.15)),
                'Ask the Expert' => max(0, (int) round($visitTotal * 0.12)),
                'Milestone'      => max(0, (int) round($visitTotal * 0.08)),
                'Go Green'       => max(0, (int) round($visitTotal * 0.1)),
                'RIM Test'       => max(0, (int) round($visitTotal * 0.07)),
                'Weight Test'    => max(0, (int) round($visitTotal * 0.06)),
            ],
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Team Overview Table (real DB rows, filter-aware grouping)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Builds real per-user rows with full KPI data.
     *
     * Grouping rules:
     *   - No filters   → State → Zone → User (3-level merged cells)
     *   - Zone filter  → State → User       (2-level)
     *   - User filter  → flat single row
     */
    private function buildTeamOverview(?array $filteredIds, array $filters): array
    {
        $state  = $filters['state'] ?? null;
        $zone   = $filters['zone']   ?? null;
        $userId = $filters['user_id'] ?? null;
        $start  = $filters['start']  ?? now()->startOfMonth()->toDateString();
        $end    = $filters['end']    ?? now()->endOfMonth()->toDateString();

        // Sanitize dates (prevent SQL injection via date strings)
        $start = date('Y-m-d', strtotime($start));
        $end   = date('Y-m-d', strtotime($end));

        // ── 1. Fetch all matching users with their per-period KPIs ────────────
        $userRows = DB::table('users as u')
            ->select(
                'u.id',
                'u.user_name',
                'u.state',
                'u.zone',
                // Working days from attendance
                DB::raw("(SELECT COUNT(DISTINCT DATE(a.clockIn))
                           FROM attendance_sheet a
                           WHERE a.usr_id = u.id
                             AND DATE(a.clockIn) BETWEEN '$start' AND '$end') AS working_days"),
                // Lead counts by status
                DB::raw("(SELECT COUNT(*) FROM leads l
                           WHERE l.agent_id = u.id
                             AND LOWER(l.lead_status) = 'open'
                             AND DATE(l.created_at) BETWEEN '$start' AND '$end') AS lead_open"),
                DB::raw("(SELECT COUNT(*) FROM leads l
                           WHERE l.agent_id = u.id
                             AND LOWER(l.lead_status) = 'lost'
                             AND DATE(l.created_at) BETWEEN '$start' AND '$end') AS lead_lost"),
                DB::raw("(SELECT COUNT(*) FROM leads l
                           WHERE l.agent_id = u.id
                             AND LOWER(l.lead_status) = 'won'
                             AND DATE(l.created_at) BETWEEN '$start' AND '$end') AS lead_won"),
                DB::raw("(SELECT COUNT(*) FROM leads l
                           WHERE l.agent_id = u.id
                             AND DATE(l.created_at) BETWEEN '$start' AND '$end') AS lead_total"),
                DB::raw("(SELECT COALESCE(SUM(l.deal_quantity), 0) FROM leads l
                           WHERE l.agent_id = u.id
                             AND LOWER(l.lead_status) = 'won'
                             AND DATE(l.created_at) BETWEEN '$start' AND '$end') AS won_vol"),
                DB::raw("(SELECT COALESCE(SUM(l.deal_quantity), 0) FROM leads l
                           WHERE l.agent_id = u.id
                             AND DATE(l.created_at) BETWEEN '$start' AND '$end') AS deal_vol"),
                // Visits
                DB::raw("(SELECT COUNT(*) FROM visit_schedules vs
                           WHERE vs.user_id = u.id
                             AND LOWER(vs.visit_type) = 'visit'
                             AND DATE(vs.created_at) BETWEEN '$start' AND '$end') AS visit"),
                DB::raw("(SELECT COUNT(*) FROM visit_schedules vs
                           WHERE vs.user_id = u.id
                             AND LOWER(vs.visit_type) IN ('re-visit', 'revisit')
                             AND DATE(vs.created_at) BETWEEN '$start' AND '$end') AS revisit"),
                // Activity counts – Meetings
                DB::raw("(SELECT COUNT(*) FROM activities ac
                           WHERE ac.created_by = u.id
                             AND ac.activity_type = 'meeting'
                             AND (ac.meeting_type = 'Consumer' OR (ac.meeting_type IS NULL AND (LOWER(ac.meeting_title) LIKE '%consumer%' OR LOWER(ac.meeting_title) LIKE '%customer%' OR LOWER(ac.meeting_title) LIKE '%costomer%' OR LOWER(ac.meeting_title) LIKE '%coustomer%')))
                             AND DATE(ac.created_at) BETWEEN '$start' AND '$end') AS meetings_consumer"),
                DB::raw("(SELECT COUNT(*) FROM activities ac
                           WHERE ac.created_by = u.id
                             AND ac.activity_type = 'meeting'
                             AND (ac.meeting_type = 'Contractor' OR (ac.meeting_type IS NULL AND (LOWER(ac.meeting_title) LIKE '%contract%' OR LOWER(ac.meeting_title) LIKE '%cont %')))
                             AND DATE(ac.created_at) BETWEEN '$start' AND '$end') AS meetings_contractor"),
                DB::raw("(SELECT COUNT(*) FROM activities ac
                           WHERE ac.created_by = u.id
                             AND ac.activity_type = 'meeting'
                             AND (ac.meeting_type = 'Architects' OR (ac.meeting_type IS NULL AND (LOWER(ac.meeting_title) LIKE '%arch%' OR LOWER(ac.meeting_title) LIKE '% ar %' OR LOWER(ac.meeting_title) LIKE 'ar.%')))
                             AND DATE(ac.created_at) BETWEEN '$start' AND '$end') AS meetings_architects"),
                DB::raw("(SELECT COUNT(*) FROM activities ac
                           WHERE ac.created_by = u.id
                             AND ac.activity_type = 'meeting'
                             AND (ac.meeting_type = 'Mosan' OR (ac.meeting_type IS NULL AND (LOWER(ac.meeting_title) LIKE '%mason%' OR LOWER(ac.meeting_title) LIKE '%masan%')))
                             AND DATE(ac.created_at) BETWEEN '$start' AND '$end') AS meetings_mosan"),
                // Activity counts – Initiatives
                DB::raw("(SELECT COUNT(*) FROM activities ac
                           WHERE ac.created_by = u.id
                             AND ac.activity_type = 'expert_camp'
                             AND DATE(ac.created_at) BETWEEN '$start' AND '$end') AS ask_the_expert"),
                DB::raw("(SELECT COUNT(*) FROM activities ac
                           WHERE ac.created_by = u.id
                             AND ac.activity_type = 'milestone'
                             AND DATE(ac.created_at) BETWEEN '$start' AND '$end') AS milestone"),
                DB::raw("(SELECT COUNT(*) FROM activities ac
                           WHERE ac.created_by = u.id
                             AND ac.activity_type = 'green_certificate'
                             AND DATE(ac.created_at) BETWEEN '$start' AND '$end') AS go_green"),
                DB::raw("(SELECT COUNT(*) FROM activities ac
                           WHERE ac.created_by = u.id
                             AND ac.activity_type = 'rim_test'
                             AND DATE(ac.created_at) BETWEEN '$start' AND '$end') AS rim_test"),
                DB::raw("(SELECT COUNT(*) FROM activities ac
                           WHERE ac.created_by = u.id
                             AND ac.activity_type = 'weight_test'
                             AND DATE(ac.created_at) BETWEEN '$start' AND '$end') AS weight_test"),
                // Assigned company counts via usr_assigned_company pivot
                DB::raw("(SELECT COUNT(*) FROM usr_assigned_company uac
                           INNER JOIN companies c ON c.id = uac.cmp_id
                           WHERE uac.usr_id = u.id
                             AND c.company_type = 'Dealer'
                             AND (c.status = 'active' OR c.status IS NULL)) AS no_of_dealers"),
                DB::raw("(SELECT COUNT(*) FROM usr_assigned_company uac
                           INNER JOIN companies c ON c.id = uac.cmp_id
                           WHERE uac.usr_id = u.id
                             AND c.company_type = 'Architect'
                             AND (c.status = 'active' OR c.status IS NULL)) AS no_of_architects"),
                DB::raw("(SELECT COUNT(*) FROM usr_assigned_company uac
                           INNER JOIN companies c ON c.id = uac.cmp_id
                           WHERE uac.usr_id = u.id
                             AND c.company_type = 'Mason'
                             AND (c.status = 'active' OR c.status IS NULL)) AS no_of_masons")
            )
            ->whereNull('u.deleted_at')
            ->where('u.status', 'active')
            ->whereNotIn('u.role_id', [5, 8])
            ->when($filteredIds !== null, fn($q) => $q->whereIn('u.id', $filteredIds))
            ->orderBy('u.state')
            ->orderBy('u.zone')
            ->orderBy('u.user_name')
            ->get();

        // ── 2. Group rows based on active filter mode ─────────────────────────
        if ($userId) {
            // Single user — flat list, no grouping
            $rows = $userRows->map(fn($u) => $this->formatUserRow($u))->values()->all();
            $mode = 'user';
        } elseif ($zone) {
            // Zone selected: group by State → User (zone is a fixed context)
            $byState = [];
            foreach ($userRows as $u) {
                $byState[$u->state ?? ''][] = $this->formatUserRow($u);
            }
            $rows = $this->flattenTwoLevel($byState);
            $mode = 'zone';
        } 
        elseif ($state) {

            $byZone = [];

            foreach ($userRows as $u) {
                $byZone[$u->zone ?? 'N/A'][] = $this->formatUserRow($u);
            }

            $rows = $this->flattenTwoLevel($byZone);
            $mode = 'state';

        }
        else {
            // No filter: group by State → Zone → User
            $byStateZone = [];
            foreach ($userRows as $u) {
                $byStateZone[$u->state ?? ''][$u->zone ?? 'N/A'][] = $this->formatUserRow($u);
            }
            $rows = $this->flattenThreeLevel($byStateZone);
            $mode = 'default';
        }

        return [
            'title' => 'TEAM / NETWORK DETAILS',
            'mode'  => $mode,
            'rows'  => $rows,
        ];
    }

    /**
     * Format a single DB user row into the API response shape.
     */
    private function formatUserRow(object $u): array
    {
        return [
            'state'               => $u->state ?? '',
            'zone'                => $u->zone  ?? '',
            'user_name'           => $u->user_name ?? '',
            'no_of_dealers'       => (int) ($u->no_of_dealers    ?? 0),
            'no_of_architects'    => (int) ($u->no_of_architects ?? 0),
            'no_of_masons'        => (int) ($u->no_of_masons     ?? 0),
            'working_days'        => (int) ($u->working_days     ?? 0),
            'lead_open'           => (int) ($u->lead_open        ?? 0),
            'lead_lost'           => (int) ($u->lead_lost        ?? 0),
            'lead_won'            => (int) ($u->lead_won         ?? 0),
            'lead_total'          => (int) ($u->lead_total       ?? 0),
            'won_vol'             => (float) ($u->won_vol        ?? 0),
            'deal_vol'            => (float) ($u->deal_vol       ?? 0),
            'visit'               => (int) ($u->visit            ?? 0),
            'revisit'             => (int) ($u->revisit          ?? 0),
            'meetings_consumer'   => (int) ($u->meetings_consumer   ?? 0),
            'meetings_contractor' => (int) ($u->meetings_contractor ?? 0),
            'meetings_architects' => (int) ($u->meetings_architects ?? 0),
            'meetings_mosan'      => (int) ($u->meetings_mosan      ?? 0),
            'ask_the_expert'      => (int) ($u->ask_the_expert      ?? 0),
            'milestone'           => (int) ($u->milestone           ?? 0),
            'go_green'            => (int) ($u->go_green            ?? 0),
            'rim_test'            => (int) ($u->rim_test            ?? 0),
            'weight_test'         => (int) ($u->weight_test         ?? 0),
        ];
    }

    /**
     * Flatten State → [rows] into a flat array keeping state on first row per group.
     */
    private function flattenTwoLevel(array $byState): array
    {
        $flat = [];
        foreach ($byState as $state => $rows) {
            foreach ($rows as $i => $row) {
                $row['_group_state']     = $state;
                $row['_group_state_idx'] = $i;           // 0 = first row → show merged state cell
                $row['_group_state_len'] = count($rows); // rowspan
                $flat[] = $row;
            }
        }
        return $flat;
    }

    /**
     * Flatten State → Zone → [rows] into a flat array with merge metadata.
     */
    private function flattenThreeLevel(array $byStateZone): array
    {
        $flat = [];
        foreach ($byStateZone as $state => $zones) {
            // Count total rows for this state (for state rowspan)
            $stateTotalRows = array_sum(array_map('count', $zones));
            $stateIdx = 0;

            foreach ($zones as $zone => $rows) {
                foreach ($rows as $i => $row) {
                    $row['_group_state']     = $state;
                    $row['_group_state_idx'] = $stateIdx;       // 0 = first → show state cell
                    $row['_group_state_len'] = $stateTotalRows;
                    $row['_group_zone']      = $zone;
                    $row['_group_zone_idx']  = $i;              // 0 = first → show zone cell
                    $row['_group_zone_len']  = count($rows);
                    $flat[] = $row;
                    $stateIdx++;
                }
            }
        }
        return $flat;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Filter helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Narrow $scopedUserIds by optional zone / user_id filters.
     */
    private function applyFilters(?array $scopedUserIds, array $filters): ?array
    {
        $state  = $filters['state'] ?? null;
        $zone   = $filters['zone'] ?? null;
        $userId = $filters['user_id'] ?? null;

        if (!$state && !$zone && !$userId) {
            return $scopedUserIds;
        }

        $query = DB::table('users')
            ->select('id')
            ->whereNotIn('role_id', [5, 8])
            ->whereNull('deleted_at');

        if ($scopedUserIds !== null) {
            $query->whereIn('id', $scopedUserIds);
        }

        // Filter by selected state
        if ($state) {
            $query->where('state', $state);
        }

        // Filter by selected zone
        if ($zone) {
            $query->where('zone', $zone);
        }

        // Filter by selected user
        if ($userId) {
            $query->where('id', $userId);
        }

        return $query->pluck('id')->toArray();
    }

    private function getScopedUserIds(): array
    {
        $query  = DB::table('users')->select('id')->whereNull('deleted_at');
        $scoped = UserHierarchy::applyUserScope($query, 'users');
        return $scoped->pluck('id')->toArray();
    }
}
