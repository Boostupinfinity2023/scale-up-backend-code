<?php

namespace App\Services\Calling;

use Illuminate\Support\Facades\DB;

class CallingDashboardService
{
    public function getDashboard(?int $userId = null): array
    {
        $loginUser = auth()->user();
        $isCallingDept = $this->isCallingDepartment($loginUser?->role_id);

        $telecallerId = $isCallingDept ? (int) $loginUser->id : $userId;

        $monthStart = now()->startOfMonth()->toDateTimeString();
        $monthEnd = now()->endOfMonth()->toDateTimeString();
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $telecaller = null;
        if (!empty($telecallerId)) {
            $telecaller = DB::table('users')
                ->where('id', $telecallerId)
                ->select('id', 'user_name', 'email', 'contact_number')
                ->first();
        }

        $totalLeads = (int) DB::table('leads')
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->count();

        $calledLeadsQuery = DB::table('lead_comments as cc')
            ->join('leads', 'leads.id', '=', 'cc.source_id')
            ->where('cc.source_type', 'calling')
            ->whereNull('cc.parent_id')
            ->whereBetween('cc.created_at', [$monthStart, $monthEnd])
            ->whereBetween('leads.created_at', [$monthStart, $monthEnd]);

        if (!empty($telecallerId)) {
            $calledLeadsQuery->where('cc.added_by', $telecallerId);
        }

        $callingDone = (int) $calledLeadsQuery->distinct()->count('cc.source_id');
        $callingPending = max(0, $totalLeads - $callingDone);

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
            'month' => now()->format('M Y'),
            'monthly' => [
                'total_leads' => $totalLeads,
                'calling_done' => $callingDone,
                'calling_pending' => $callingPending,
            ],
            'stats' => [
                'total_calling' => $totalCalling,
                'last_day_calling' => $lastDayCalling,
            ],
        ];
    }

    public function getTelecallers(): array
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

            $users = $usersQuery->orderBy('users.user_name')->get();
        }

        $userIds = $users->pluck('id')->all();
        $statsByUser = $this->callingStatsByUser($userIds);
        $upcomingByUser = $this->upcomingCountByUser($userIds);
        $monthStart = now()->startOfMonth()->toDateTimeString();
        $monthEnd = now()->endOfMonth()->toDateTimeString();
        $totalLeads = (int) DB::table('leads')
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->count();

        return $users->map(function ($user) use ($statsByUser, $upcomingByUser, $totalLeads) {
            $stats = $statsByUser[$user->id] ?? null;
            $callingDone = (int) ($stats->calling_done ?? 0);

            return [
                'id' => $user->id,
                'name' => $user->user_name,
                'email' => $user->email,
                'phone' => $user->contact_number,
                'total_calling' => (int) ($stats->total_calling ?? 0),
                'last_day_calling' => (int) ($stats->last_day_calling ?? 0),
                'calling_done' => $callingDone,
                'calling_pending' => max(0, $totalLeads - $callingDone),
                'upcoming_calls' => (int) ($upcomingByUser[$user->id] ?? 0),
            ];
        })->values()->all();
    }

    public function getUpcomingCallsPaginated(?int $userId = null, int $page = 1, int $limit = 10): array
    {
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
            ->whereNotNull('lc.followup_date')
            ->where('lc.followup_date', '>=', now()->subDays(7)->toDateString());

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

    private function callingStatsByUser(array $userIds)
    {
        if (empty($userIds)) {
            return collect();
        }

        $monthStart = now()->startOfMonth()->toDateTimeString();
        $monthEnd = now()->endOfMonth()->toDateTimeString();
        $yesterday = now()->subDay()->toDateString();

        return DB::table('lead_comments as cc')
            ->leftJoin('leads', function ($join) use ($monthStart, $monthEnd) {
                $join->on('leads.id', '=', 'cc.source_id')
                    ->whereBetween('leads.created_at', [$monthStart, $monthEnd]);
            })
            ->where('cc.source_type', 'calling')
            ->whereNull('cc.parent_id')
            ->whereIn('cc.added_by', $userIds)
            ->groupBy('cc.added_by')
            ->selectRaw(
                'cc.added_by,
                COUNT(*) as total_calling,
                SUM(CASE WHEN DATE(cc.created_at) = ? THEN 1 ELSE 0 END) as last_day_calling,
                COUNT(DISTINCT CASE WHEN cc.created_at BETWEEN ? AND ? AND leads.id IS NOT NULL THEN cc.source_id END) as calling_done',
                [$yesterday, $monthStart, $monthEnd]
            )
            ->get()
            ->keyBy('added_by');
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
