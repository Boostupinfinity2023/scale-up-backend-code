<?php

namespace App\Services\Users;

use App\Enums\DisableAutoCheckoutStatus;
use App\Models\Users\Attendance;
use App\Models\Users\DisableAutoCheckoutRequest;
use App\Traits\UserHierarchy;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class DisableAutoCheckoutService
{
    public function currentForUser(?int $userId = null): ?DisableAutoCheckoutRequest
    {
        $userId = $userId ?? auth()->id();

        return $this->requestForDate($userId, Carbon::today());
    }

    public function create(array $data, ?int $userId = null): DisableAutoCheckoutRequest
    {
        $userId = $userId ?? auth()->id();
        $attendance = $this->todayOpenAttendance($userId);

        if (!$attendance) {
            throw new \Exception('You must be clocked in for today to request disable auto checkout.');
        }

        $today = Carbon::today()->toDateString();
        $existing = $this->requestForDate($userId, $today);

        if ($existing) {
            throw new \Exception('A disable auto checkout request already exists for today.');
        }

        try {
            return DisableAutoCheckoutRequest::create([
                'user_id' => $userId,
                'attendance_id' => $attendance->id,
                'request_date' => $today,
                'requested_at' => now(),
                'reason' => trim($data['reason']),
                'status' => DisableAutoCheckoutStatus::Pending,
                'created_at' => now(),
            ]);
        } catch (QueryException $e) {
            throw new \Exception('A disable auto checkout request already exists for today.');
        }
    }

    public function list(Request $request): array
    {
        $page = (int) ($request->page ?? 1);
        $limit = (int) ($request->limit ?? 10);
        $filters = $request->filter ?? $request->post('filter') ?? [];

        $query = DisableAutoCheckoutRequest::query()
            ->leftJoin('users', 'disable_auto_checkout_requests.user_id', '=', 'users.id')
            ->leftJoin('attendance_sheet', 'disable_auto_checkout_requests.attendance_id', '=', 'attendance_sheet.id')
            ->select(
                'disable_auto_checkout_requests.*',
                'users.user_name',
                'users.email',
                'attendance_sheet.clockIn as attendance_clock_in',
                'attendance_sheet.clockOut as attendance_clock_out',
                'attendance_sheet.work_mode'
            );

        UserHierarchy::applyUserScope($query, 'users');

        if (!empty($filters['status'])) {
            $query->where('disable_auto_checkout_requests.status', $filters['status']);
        }

        if (!empty($filters['date'])) {
            $query->whereDate('disable_auto_checkout_requests.request_date', $filters['date']);
        }

        if (!empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to'])) {
            $query->whereBetween('disable_auto_checkout_requests.requested_at', [
                $filters['dateRange']['from'] . ' 00:00:00',
                $filters['dateRange']['to'] . ' 23:59:59',
            ]);
        }

        $total = (clone $query)->count();

        $rows = $query
            ->orderBy('disable_auto_checkout_requests.created_at', 'desc')
            ->skip(($page - 1) * $limit)
            ->take($limit)
            ->get();

        return [
            'data' => $rows,
            'meta' => [
                'total' => $total,
                'active_page' => $page,
                'limit' => $limit,
                'pages' => (int) ceil($total / max($limit, 1)),
            ],
        ];
    }

    public function show(int $id): DisableAutoCheckoutRequest
    {
        $scoped = DisableAutoCheckoutRequest::query()
            ->leftJoin('users', 'disable_auto_checkout_requests.user_id', '=', 'users.id')
            ->where('disable_auto_checkout_requests.id', $id);

        UserHierarchy::applyUserScope($scoped, 'users');

        if (!$scoped->exists()) {
            throw new \Exception('Disable auto checkout request not found.');
        }

        $request = DisableAutoCheckoutRequest::query()
            ->with(['user:id,user_name,email', 'attendance'])
            ->find($id);

        if (!$request) {
            throw new \Exception('Disable auto checkout request not found.');
        }

        return $request;
    }

    public function updateStatus(array $data): DisableAutoCheckoutRequest
    {
        $request = DisableAutoCheckoutRequest::query()->find($data['id']);

        if (!$request) {
            throw new \Exception('Disable auto checkout request not found.');
        }

        if ($request->status !== DisableAutoCheckoutStatus::Pending) {
            throw new \Exception('Only pending requests can be approved or rejected.');
        }

        $newStatus = DisableAutoCheckoutStatus::from($data['status']);

        if (!in_array($newStatus, [DisableAutoCheckoutStatus::Approved, DisableAutoCheckoutStatus::Rejected], true)) {
            throw new \Exception('Invalid status.');
        }

        $request->status = $newStatus;
        $request->save();

        return $request->fresh(['user:id,user_name,email', 'attendance']);
    }

    public function expirePendingRequests(?Carbon $asOf = null): int
    {
        $asOf = $asOf ?? Carbon::today();

        return DisableAutoCheckoutRequest::query()
            ->where('status', DisableAutoCheckoutStatus::Pending)
            ->where('request_date', '<', $asOf->toDateString())
            ->update(['status' => DisableAutoCheckoutStatus::Expired->value]);
    }

    private function requestForDate(int $userId, Carbon|string $date): ?DisableAutoCheckoutRequest
    {
        $date = $date instanceof Carbon ? $date->toDateString() : $date;

        return DisableAutoCheckoutRequest::query()
            ->where('user_id', $userId)
            ->whereDate('request_date', $date)
            ->first();
    }

    private function todayOpenAttendance(int $userId): ?Attendance
    {
        return Attendance::query()
            ->where('usr_id', $userId)
            ->whereNull('clockOut')
            ->whereDate('clockIn', Carbon::today())
            ->orderByDesc('id')
            ->first();
    }
}
