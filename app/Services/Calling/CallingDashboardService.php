<?php

namespace App\Services\Calling;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CallingDashboardService
{
    public function getDashboard(?int $userId = null, ?string $startDate = null, ?string $endDate = null): array
    {
        $loginUser = auth()->user();
        $isCallingDept = $this->isCallingDepartment($loginUser?->role_id);
        $telecallerId = $isCallingDept ? (int) $loginUser->id : $userId;

        $now = Carbon::now();
        $today = $now->toDateString();
        $yesterday = $now->copy()->subDay()->toDateString();

        // 1. Date Range Handling (default: current month)
        if (empty($startDate) || empty($endDate)) {
            $rangeStart = $now->copy()->startOfMonth()->startOfDay();
            $rangeEnd = $now->copy()->endOfMonth()->endOfDay();
            $isCurrentMonth = true;
            $rangeLabel = $now->format('M Y');
            $periodLabel = 'last month';
        } else {
            $rangeStart = Carbon::parse($startDate)->startOfDay();
            $rangeEnd = Carbon::parse($endDate)->endOfDay();
            $isCurrentMonth = $rangeStart->copy()->startOfMonth()->equalTo($rangeStart)
                && $rangeEnd->copy()->endOfMonth()->equalTo($rangeEnd)
                && $rangeStart->format('Y-m') === $now->format('Y-m');
            $rangeLabel = $isCurrentMonth
                ? $now->format('M Y')
                : ($rangeStart->format('d M') . ' - ' . $rangeEnd->format('d M Y'));
            $periodLabel = $isCurrentMonth ? 'last month' : 'last period';
        }

        $rangeStartStr = $rangeStart->toDateTimeString();
        $rangeEndStr = $rangeEnd->toDateTimeString();

        // Previous period for trend calculations
        $daysDiff = $rangeStart->diffInDays($rangeEnd) + 1;
        if ($isCurrentMonth) {
            $prevStartStr = $rangeStart->copy()->subMonth()->startOfMonth()->startOfDay()->toDateTimeString();
            $prevEndStr = $rangeStart->copy()->subMonth()->endOfMonth()->endOfDay()->toDateTimeString();
        } else {
            $prevStartStr = $rangeStart->copy()->subDays($daysDiff)->startOfDay()->toDateTimeString();
            $prevEndStr = $rangeStart->copy()->subSecond()->toDateTimeString();
        }

        // Telecaller details if selected
        $telecaller = null;
        if (!empty($telecallerId)) {
            $telecaller = DB::table('users')
                ->where('id', $telecallerId)
                ->select('id', 'user_name', 'email', 'contact_number')
                ->first();
        }

        // 2. Current Period Metrics
        $totalLeads = (int) DB::table('leads')
            ->whereBetween('created_at', [$rangeStartStr, $rangeEndStr])
            ->count();

        // Calls Completed (distinct leads called in this range)
        $calledLeadsQuery = DB::table('lead_comments as cc')
            ->join('leads', 'leads.id', '=', 'cc.source_id')
            ->where('cc.source_type', 'calling')
            ->whereNull('cc.parent_id')
            ->whereBetween('cc.created_at', [$rangeStartStr, $rangeEndStr]);

        if (!empty($telecallerId)) {
            $calledLeadsQuery->where('cc.added_by', $telecallerId);
        }

        $callsCompleted = (int) (clone $calledLeadsQuery)->distinct()->count('cc.source_id');
        $callingPending = max(0, $totalLeads - $callsCompleted);

        // Converted Leads (call_status = 'converted')
        $convertedQuery = DB::table('leads')
            ->where('call_status', 'converted');

        // Rejected Leads (call_status = 'rejected')
        $rejectedQuery = DB::table('leads')
            ->where('call_status', 'rejected');

        if (!empty($telecallerId)) {
            $convertedQuery->whereExists(function ($q) use ($telecallerId) {
                $q->select(DB::raw(1))
                    ->from('lead_comments')
                    ->whereColumn('lead_comments.source_id', 'leads.id')
                    ->where('lead_comments.source_type', 'calling')
                    ->where('lead_comments.added_by', $telecallerId);
            });

            $rejectedQuery->whereExists(function ($q) use ($telecallerId) {
                $q->select(DB::raw(1))
                    ->from('lead_comments')
                    ->whereColumn('lead_comments.source_id', 'leads.id')
                    ->where('lead_comments.source_type', 'calling')
                    ->where('lead_comments.added_by', $telecallerId);
            });
        } else {
            $convertedQuery->whereBetween('created_at', [$rangeStartStr, $rangeEndStr]);
            $rejectedQuery->whereBetween('created_at', [$rangeStartStr, $rangeEndStr]);
        }

        $convertedCount = (int) $convertedQuery->count();
        $rejectedCount = (int) $rejectedQuery->count();

        // Follow-ups Due in this date range
        $followupsQuery = DB::table('lead_comments as lc')
            ->whereIn('lc.source_type', ['calling', 'lead'])
            ->whereNull('lc.parent_id')
            ->whereNotNull('lc.followup_date')
            ->whereBetween('lc.followup_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()]);

        if (!empty($telecallerId)) {
            $followupsQuery->where('lc.added_by', $telecallerId);
        }
        $followupsDueCount = (int) $followupsQuery->count();

        // Regional Summary in current range
        $regionalStats = DB::table('leads')
            ->whereBetween('created_at', [$rangeStartStr, $rangeEndStr])
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN LOWER(state) LIKE '%punjab%' OR LOWER(state) LIKE 'pb%' OR LOWER(state) = 'p' THEN 1 ELSE 0 END) as pb,
                SUM(CASE WHEN LOWER(state) LIKE '%himachal%' OR LOWER(state) LIKE 'hp%' THEN 1 ELSE 0 END) as hp
            ")
            ->first();

        $regTotal = (int) ($regionalStats->total ?? $totalLeads);
        $regPb = (int) ($regionalStats->pb ?? 0);
        $regHp = (int) ($regionalStats->hp ?? 0);
        $pbPct = $regTotal > 0 ? (int) round(($regPb / $regTotal) * 100) : 0;
        $hpPct = $regTotal > 0 ? (int) round(($regHp / $regTotal) * 100) : 0;

        // 3. Previous Period Metrics for Trends
        $prevTotalLeads = (int) DB::table('leads')
            ->whereBetween('created_at', [$prevStartStr, $prevEndStr])
            ->count();

        $prevCalledQuery = DB::table('lead_comments as cc')
            ->join('leads', 'leads.id', '=', 'cc.source_id')
            ->where('cc.source_type', 'calling')
            ->whereNull('cc.parent_id')
            ->whereBetween('cc.created_at', [$prevStartStr, $prevEndStr]);

        if (!empty($telecallerId)) {
            $prevCalledQuery->where('cc.added_by', $telecallerId);
        }

        $prevCallsCompleted = (int) (clone $prevCalledQuery)->distinct()->count('cc.source_id');
        $prevPending = max(0, $prevTotalLeads - $prevCallsCompleted);

        $prevConvertedQuery = DB::table('leads')
            ->where('call_status', 'converted');

        $prevRejectedQuery = DB::table('leads')
            ->where('call_status', 'rejected');

        if (!empty($telecallerId)) {
            $prevConvertedQuery->whereExists(function ($q) use ($telecallerId) {
                $q->select(DB::raw(1))
                    ->from('lead_comments')
                    ->whereColumn('lead_comments.source_id', 'leads.id')
                    ->where('lead_comments.source_type', 'calling')
                    ->where('lead_comments.added_by', $telecallerId);
            });

            $prevRejectedQuery->whereExists(function ($q) use ($telecallerId) {
                $q->select(DB::raw(1))
                    ->from('lead_comments')
                    ->whereColumn('lead_comments.source_id', 'leads.id')
                    ->where('lead_comments.source_type', 'calling')
                    ->where('lead_comments.added_by', $telecallerId);
            });
        } else {
            $prevConvertedQuery->whereBetween('created_at', [$prevStartStr, $prevEndStr]);
            $prevRejectedQuery->whereBetween('created_at', [$prevStartStr, $prevEndStr]);
        }

        $prevConverted = (int) $prevConvertedQuery->count();
        $prevRejected = (int) $prevRejectedQuery->count();

        $prevFollowupsQuery = DB::table('lead_comments as lc')
            ->whereIn('lc.source_type', ['calling', 'lead'])
            ->whereNull('lc.parent_id')
            ->whereNotNull('lc.followup_date')
            ->whereBetween('lc.followup_date', [Carbon::parse($prevStartStr)->toDateString(), Carbon::parse($prevEndStr)->toDateString()]);

        if (!empty($telecallerId)) {
            $prevFollowupsQuery->where('lc.added_by', $telecallerId);
        }
        $prevFollowups = (int) $prevFollowupsQuery->count();

        // 4. Calling activity count
        $callingQuery = DB::table('lead_comments')
            ->where('source_type', 'calling')
            ->whereNull('parent_id');

        if (!empty($telecallerId)) {
            $callingQuery->where('added_by', $telecallerId);
        }

        $totalCalling = (int) (clone $callingQuery)->count();
        $lastDayCalling = (int) (clone $callingQuery)->whereDate('created_at', $yesterday)->count();

        return [
            'telecaller' => $telecaller ? [
                'id' => $telecaller->id,
                'name' => $telecaller->user_name,
                'email' => $telecaller->email,
                'phone' => $telecaller->contact_number,
            ] : null,
            'current_date' => $today,
            'month' => $rangeLabel,
            'date_range' => [
                'start_date' => $rangeStart->toDateString(),
                'end_date' => $rangeEnd->toDateString(),
                'label' => $rangeLabel,
                'is_current_month' => $isCurrentMonth,
            ],
            'cards' => [
                'total_leads' => [
                    'label' => 'Total Leads',
                    'value' => $totalLeads,
                    'trend' => $this->calculateTrend($totalLeads, $prevTotalLeads, $periodLabel),
                ],
                'calls_completed' => [
                    'label' => 'Calls Completed',
                    'value' => $callsCompleted,
                    'trend' => $this->calculateTrend($callsCompleted, $prevCallsCompleted, $periodLabel),
                ],
                'pending' => [
                    'label' => 'Pending',
                    'value' => $callingPending,
                    'trend' => $this->calculateTrend($callingPending, $prevPending, $periodLabel),
                ],
                'converted' => [
                    'label' => 'Converted',
                    'value' => $convertedCount,
                    'trend' => $this->calculateTrend($convertedCount, $prevConverted, $periodLabel),
                ],
                'followups_due' => [
                    'label' => 'Follow-ups Due',
                    'value' => $followupsDueCount,
                    'trend' => $this->calculateTrend($followupsDueCount, $prevFollowups, $periodLabel),
                ],
                'rejected' => [
                    'label' => 'Rejected',
                    'value' => $rejectedCount,
                    'trend' => $this->calculateTrend($rejectedCount, $prevRejected, $periodLabel),
                ],
            ],
            'regional_summary' => [
                'title' => 'Regional Summary',
                'total' => $regTotal,
                'pb' => $regPb,
                'pb_percentage' => $pbPct,
                'hp' => $regHp,
                'hp_percentage' => $hpPct,
            ],
            'monthly' => [
                'total_leads' => $totalLeads,
                'calling_done' => $callsCompleted,
                'calling_pending' => $callingPending,
            ],
            'stats' => [
                'total_calling' => $totalCalling,
                'last_day_calling' => $lastDayCalling,
            ],
        ];
    }

    public function getTelecallers(?string $startDate = null, ?string $endDate = null): array
    {
        $loginUser = auth()->user();
        if ($this->isCallingDepartment($loginUser?->role_id)) {
            $users = DB::table('users')
                ->join('usr_roles', 'usr_roles.id', '=', 'users.role_id')
                ->where('users.id', $loginUser->id)
                ->select('users.id', 'users.user_name', 'users.email', 'users.contact_number')
                ->get();
        } else {
            $usersQuery = DB::table('users')
                ->join('usr_roles', 'usr_roles.id', '=', 'users.role_id')
                ->where('usr_roles.role_code', 'calling_department')
                ->select('users.id', 'users.user_name', 'users.email', 'users.contact_number');

            if ($this->usersHasDeletedAt()) {
                $usersQuery->whereNull('users.deleted_at');
            }

            $users = $usersQuery->orderBy('users.id')->get();
        }

        $now = Carbon::now();
        if (empty($startDate) || empty($endDate)) {
            $rangeStart = $now->copy()->startOfMonth()->startOfDay();
            $rangeEnd = $now->copy()->endOfMonth()->endOfDay();
            $rangeLabel = 'Current Month Status';
            $leadsRangeLabel = 'Current Leads Status';
        } else {
            $rangeStart = Carbon::parse($startDate)->startOfDay();
            $rangeEnd = Carbon::parse($endDate)->endOfDay();
            $isCurr = $rangeStart->copy()->startOfMonth()->equalTo($rangeStart)
                && $rangeEnd->copy()->endOfMonth()->equalTo($rangeEnd)
                && $rangeStart->format('Y-m') === $now->format('Y-m');
            $rangeLabel = $isCurr ? 'Current Month Status' : ($rangeStart->format('d M') . ' - ' . $rangeEnd->format('d M') . ' Status');
            $leadsRangeLabel = $isCurr ? 'Current Leads Status' : ($rangeStart->format('d M') . ' - ' . $rangeEnd->format('d M') . ' Leads');
        }

        $rangeStartStr = $rangeStart->toDateTimeString();
        $rangeEndStr = $rangeEnd->toDateTimeString();
        $today = $now->toDateString();
        $yesterday = $now->copy()->subDay()->toDateString();

        $userIds = $users->pluck('id')->all();
        if (empty($userIds)) {
            return [];
        }

        $totalLeadsAllTime = (int) DB::table('leads')->count();
        $totalLeadsRange = (int) DB::table('leads')->whereBetween('created_at', [$rangeStartStr, $rangeEndStr])->count();
        $userCount = max(1, count($users));
        $allocatedPerUserAllTime = (int) ceil($totalLeadsAllTime / $userCount);
        $allocatedPerUserRange = (int) ceil($totalLeadsRange / $userCount);

        // 1. Overall stats by user (all-time)
        $overallStats = DB::table('lead_comments as cc')
            ->join('leads as l', 'l.id', '=', 'cc.source_id')
            ->where('cc.source_type', 'calling')
            ->whereNull('cc.parent_id')
            ->whereIn('cc.added_by', $userIds)
            ->groupBy('cc.added_by')
            ->selectRaw("
                cc.added_by,
                COUNT(*) as total_calls,
                COUNT(DISTINCT cc.source_id) as leads_called,
                COUNT(DISTINCT CASE WHEN l.lead_status = 'won' OR l.call_status = 'converted' THEN l.id END) as converted,
                COUNT(DISTINCT CASE WHEN l.lead_status = 'lost' OR l.call_status = 'rejected' THEN l.id END) as rejected,
                COUNT(DISTINCT CASE WHEN (l.lead_status = 'open' OR l.lead_status IS NULL) AND (l.call_status = 'pending' OR l.call_status IS NULL) THEN l.id END) as followup
            ")
            ->get()
            ->keyBy('added_by');

        // 2. Range stats by user (filtered period)
        $rangeStats = DB::table('lead_comments as cc')
            ->join('leads as l', 'l.id', '=', 'cc.source_id')
            ->where('cc.source_type', 'calling')
            ->whereNull('cc.parent_id')
            ->whereIn('cc.added_by', $userIds)
            ->whereBetween('cc.created_at', [$rangeStartStr, $rangeEndStr])
            ->groupBy('cc.added_by')
            ->selectRaw("
                cc.added_by,
                COUNT(*) as total_calls,
                COUNT(DISTINCT cc.source_id) as leads_called,
                SUM(CASE WHEN DATE(cc.created_at) = ? THEN 1 ELSE 0 END) as current_day_calling,
                SUM(CASE WHEN DATE(cc.created_at) = ? THEN 1 ELSE 0 END) as last_day_calling,
                COUNT(DISTINCT CASE WHEN l.lead_status = 'won' OR l.call_status = 'converted' THEN l.id END) as converted,
                COUNT(DISTINCT CASE WHEN l.lead_status = 'lost' OR l.call_status = 'rejected' THEN l.id END) as rejected,
                COUNT(DISTINCT CASE WHEN (l.lead_status = 'open' OR l.lead_status IS NULL) AND (l.call_status = 'pending' OR l.call_status IS NULL) THEN l.id END) as followup
            ", [$today, $yesterday])
            ->get()
            ->keyBy('added_by');

        $upcomingByUser = $this->upcomingCountByUser($userIds);

        return $users->map(function ($user, $index) use (
            $overallStats,
            $rangeStats,
            $upcomingByUser,
            $allocatedPerUserAllTime,
            $allocatedPerUserRange,
            $rangeLabel,
            $leadsRangeLabel
        ) {
            $ov = $overallStats[$user->id] ?? null;
            $rg = $rangeStats[$user->id] ?? null;

            // Overall Performance (3 columns with progress bars)
            $ovCallingDone = (int) ($ov->leads_called ?? 0);
            $ovTotalLeads = max($allocatedPerUserAllTime, $ovCallingDone);
            $ovPending = max(0, $ovTotalLeads - $ovCallingDone);

            $ovConverted = (int) ($ov->converted ?? 0);
            $ovFollowup = (int) ($ov->followup ?? 0);
            $ovRejected = (int) ($ov->rejected ?? 0);
            $ovTotalStatus = max(1, $ovConverted + $ovFollowup + $ovRejected);

            $ovConvertedPct = round(($ovConverted / $ovTotalStatus) * 100, 1);
            $ovFollowupPct = round(($ovFollowup / $ovTotalStatus) * 100, 1);
            $ovRejectedPct = round(($ovRejected / $ovTotalStatus) * 100, 1);

            // Range Performance (Current Month Status - 5 columns)
            $rgCallingDone = (int) ($rg->leads_called ?? 0);
            $rgTotalLeads = max($allocatedPerUserRange, $rgCallingDone);
            $rgPending = max(0, $rgTotalLeads - $rgCallingDone);

            $rgCurrentDayCalling = (int) ($rg->current_day_calling ?? 0);
            $rgLastDayCalling = (int) ($rg->last_day_calling ?? 0);

            // Current Leads Status (3 columns with badges)
            $rgConverted = (int) ($rg->converted ?? 0);
            $rgFollowup = (int) ($rg->followup ?? 0);
            $rgRejected = (int) ($rg->rejected ?? 0);
            $rgTotalStatus = max(1, $rgConverted + $rgFollowup + $rgRejected);

            $rgConvertedPct = round(($rgConverted / $rgTotalStatus) * 100, 1);
            $rgFollowupPct = round(($rgFollowup / $rgTotalStatus) * 100, 1);
            $rgRejectedPct = round(($rgRejected / $rgTotalStatus) * 100, 1);

            $tcCode = sprintf("TC %02d", $index + 1);

            return [
                'id' => $user->id,
                'tc_code' => $tcCode,
                'name' => $user->user_name,
                'email' => $user->email,
                'phone' => $user->contact_number,

                // Group 1: Performance
                'performance' => [
                    'total_leads' => $ovTotalLeads,
                    'total_calling_done' => $ovCallingDone,
                    'pending' => $ovPending,
                    'calling_done_pct' => $ovTotalLeads > 0 ? round(($ovCallingDone / $ovTotalLeads) * 100, 1) : 0,
                    'pending_pct' => $ovTotalLeads > 0 ? round(($ovPending / $ovTotalLeads) * 100, 1) : 0,
                ],

                // Group 2: Overall Leads Status
                'overall_leads_status' => [
                    'converted' => $ovConverted,
                    'converted_pct' => $ovConvertedPct,
                    'followup' => $ovFollowup,
                    'followup_pct' => $ovFollowupPct,
                    'rejected' => $ovRejected,
                    'rejected_pct' => $ovRejectedPct,
                ],

                // Group 3: Current Month / Range Status
                'range_status' => [
                    'label' => $rangeLabel,
                    'total_leads' => $rgTotalLeads,
                    'total_calling_done' => $rgCallingDone,
                    'pending' => $rgPending,
                    'current_day_calling' => $rgCurrentDayCalling,
                    'last_day' => $rgLastDayCalling,
                ],

                // Group 4: Current Leads Status
                'current_leads_status' => [
                    'label' => $leadsRangeLabel,
                    'converted' => $rgConverted,
                    'converted_pct' => $rgConvertedPct,
                    'followup' => $rgFollowup,
                    'followup_pct' => $rgFollowupPct,
                    'rejected' => $rgRejected,
                    'rejected_pct' => $rgRejectedPct,
                ],

                // Backward compatibility properties
                'total_calling' => (int) ($ov->total_calls ?? 0),
                'last_day_calling' => $rgLastDayCalling,
                'calling_done' => $rgCallingDone,
                'calling_pending' => $rgPending,
                'upcoming_calls' => (int) ($upcomingByUser[$user->id] ?? 0),
            ];
        })->values()->all();
    }

    public function getUpcomingCallsPaginated(
        ?int $userId = null,
        int $page = 1,
        int $limit = 10,
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $loginUser = auth()->user();
        $isCallingDept = $this->isCallingDepartment($loginUser?->role_id);
        $telecallerId = $isCallingDept ? (int) $loginUser->id : $userId;
        $today = now()->toDateString();

        $page = max(1, $page);
        $limit = max(1, min(50, $limit));

        $query = DB::table('lead_comments as lc')
            ->join('leads', 'leads.id', '=', 'lc.source_id')
            ->leftJoin('users as u', 'u.id', '=', 'lc.added_by')
            ->whereIn('lc.source_type', ['calling', 'lead'])
            ->whereNull('lc.parent_id')
            ->whereNotNull('lc.followup_date');

        if (!empty($startDate) && !empty($endDate)) {
            $query->whereBetween('lc.followup_date', [$startDate, $endDate]);
        } else {
            $query->where('lc.followup_date', '>=', now()->subDays(7)->toDateString());
        }

        if (!empty($telecallerId)) {
            $query->where('lc.added_by', $telecallerId);
        }

        $total = (clone $query)->count();

        $rows = $query
            ->orderBy('lc.followup_date')
            ->orderBy('lc.followup_time')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->select(
                'lc.id as comment_id',
                'leads.id as lead_id',
                'leads.customer_name',
                'leads.phone_number',
                'leads.district',
                'leads.state',
                'lc.followup_date',
                'lc.followup_time',
                'lc.comment',
                'u.id as telecaller_id',
                'u.user_name as telecaller_name'
            )
            ->get();

        $data = $rows->map(function ($row) use ($today) {
            $status = 'upcoming';
            if ($row->followup_date === $today) {
                $status = 'today';
            } elseif ($row->followup_date < $today) {
                $status = 'overdue';
            }

            return [
                'comment_id' => $row->comment_id,
                'lead_id' => $row->lead_id,
                'customer_name' => $row->customer_name,
                'phone_number' => $row->phone_number,
                'district' => $row->district,
                'state' => $row->state,
                'followup_date' => $row->followup_date,
                'followup_time' => $row->followup_time,
                'comment' => $row->comment,
                'telecaller_id' => $row->telecaller_id,
                'telecaller_name' => $row->telecaller_name,
                'status' => $status,
            ];
        })->all();

        return [
            'data' => $data,
            'meta' => [
                'total' => $total,
                'active_page' => $page,
                'limit' => $limit,
                'pages' => $limit > 0 ? (int) ceil($total / $limit) : 0,
            ],
        ];
    }

    private function calculateTrend(int $current, int $prev, string $label): array
    {
        if ($prev === 0) {
            $pct = $current > 0 ? 100 : 0;
        } else {
            $pct = (int) round((($current - $prev) / $prev) * 100);
        }

        $direction = $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'neutral');
        $sign = $pct > 0 ? '+' : '';
        $text = "{$sign}{$pct}% vs. {$label}";

        return [
            'percentage' => $pct,
            'direction' => $direction,
            'text' => $text,
        ];
    }

    private function upcomingCountByUser(array $userIds)
    {
        if (empty($userIds)) {
            return [];
        }

        return DB::table('lead_comments as lc')
            ->whereIn('lc.source_type', ['calling', 'lead'])
            ->whereNull('lc.parent_id')
            ->whereIn('lc.added_by', $userIds)
            ->whereNotNull('lc.followup_date')
            ->where('lc.followup_date', '>=', now()->toDateString())
            ->groupBy('lc.added_by')
            ->select('lc.added_by', DB::raw('COUNT(*) as upcoming_calls'))
            ->pluck('upcoming_calls', 'added_by')
            ->all();
    }

    private function isCallingDepartment($roleId): bool
    {
        if (empty($roleId)) {
            return false;
        }

        return DB::table('usr_roles')
            ->where('id', $roleId)
            ->where('role_code', 'calling_department')
            ->exists();
    }

    private function usersHasDeletedAt(): bool
    {
        static $hasColumn = null;
        if ($hasColumn === null) {
            $hasColumn = DB::getSchemaBuilder()->hasColumn('users', 'deleted_at');
        }
        return $hasColumn;
    }
}
