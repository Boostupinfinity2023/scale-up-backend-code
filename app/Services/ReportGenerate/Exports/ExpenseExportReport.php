<?php

namespace App\Services\ReportGenerate\Exports;

use App\Traits\UserHierarchy;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ExpenseExportReport
{
    private $progressCallback;

    public function __construct($progressCallback = null)
    {
        $this->progressCallback = $progressCallback;
    }

    protected function getUsers(array $filters)
    {
        $userId = $filters['user'] ?? $filters['user_id'] ?? null;

        $query = DB::table('users');

        if (!empty($userId)) {
            $query->where('users.id', $userId);
        } else {
            $query->where('users.status', 'active');
        }

        if (!empty($filters['name'])) {
            $query->where('users.user_name', 'like', '%' . trim($filters['name']) . '%');
        }

        if (!empty($filters['email'])) {
            $query->where('users.email', 'like', '%' . trim($filters['email']) . '%');
        }

        if (!empty($filters['state'])) {
            $query->where('users.state', 'like', '%' . trim($filters['state']) . '%');
        }

        if (auth()->check()) {
            $query = UserHierarchy::applyUserScope($query, 'users');
        }

        return $query->get(['id', 'user_name', 'email', 'state', 'role_id']);
    }

    protected function getDateRange(array $filters): array
    {
        $dateFrom = $filters['dateRange']['from'] ?? $filters['from'] ?? Carbon::now()->startOfMonth()->toDateString();
        $dateTo = $filters['dateRange']['to'] ?? $filters['to'] ?? Carbon::now()->endOfMonth()->toDateString();

        $from = Carbon::parse($dateFrom)->startOfDay();
        $to = Carbon::parse($dateTo)->endOfDay();

        if ($from->gt($to)) {
            $temp = $from;
            $from = $to->copy()->startOfDay();
            $to = $temp->copy()->endOfDay();
        }

        return [$from, $to];
    }

    /*
    |--------------------------------------------------------------------------
    | COUNT FOR PROGRESS
    |--------------------------------------------------------------------------
    */
    public function getCount(array $filters): int
    {
        $users = $this->getUsers($filters);
        if ($users->isEmpty()) {
            return 0;
        }

        [$from, $to] = $this->getDateRange($filters);
        $days = $from->diffInDays($to) + 1;

        return count($users) * $days;
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT EXPENSE REPORT
    |--------------------------------------------------------------------------
    */
    public function export($handle, array $filters): void
    {
        fputcsv($handle, [
            'Sr No',
            'User Name',
            'Date',
            'Clock In',
            'Clock Out',
            'Travel Type',
            'KM Covered',
            'Rate per KM (₹)',
            'Travel Cost (₹)',
            'Night Stay (₹)',
            'DA / Home Rate',
            'Meeting Expense (₹)',
            'Milestone Expense (₹)',
            'Misc. Expense (₹)',
            'Total Claim (₹)',
            'Remarks',
            'Approval Status',
        ]);

        $users = $this->getUsers($filters);
        if ($users->isEmpty()) {
            return;
        }

        [$from, $to] = $this->getDateRange($filters);
        $dateFromStr = $from->toDateString();
        $dateToStr = $to->toDateString();

        $userIds = $users->pluck('id')->toArray();
        $userIdStrings = array_map('strval', $userIds);

        // 1. Rates
        $rates = DB::table('set_rates')->where('entries_type', 'km')->get();
        $rateMap = [];
        $fallbackRateMap = [];
        foreach ($rates as $r) {
            if (!empty($r->state) && !empty($r->role_id)) {
                $rateMap[strtolower(trim($r->state)) . '_' . $r->role_id] = (float) $r->amount;
            }
            if (!empty($r->role_id)) {
                $fallbackRateMap[$r->role_id] = (float) $r->amount;
            }
        }

        // 2. Attendances
        $attendances = DB::table('attendance_sheet')
            ->whereIn('usr_id', $userIds)
            ->whereBetween('clockIn', [$dateFromStr . ' 00:00:00', $dateToStr . ' 23:59:59'])
            ->orderBy('clockIn')
            ->get();

        $attendanceLookup = [];
        foreach ($attendances as $att) {
            $d = Carbon::parse($att->clockIn)->toDateString();
            $attendanceLookup[$att->usr_id][$d][] = $att;
        }

        // 3. Expenses
        $expenses = DB::table('cmp_expense')
            ->whereIn('add_by', $userIds)
            ->where(function ($query) use ($dateFromStr, $dateToStr) {
                $query->whereBetween('date', [$dateFromStr, $dateToStr])
                    ->orWhere(function ($q) use ($dateFromStr, $dateToStr) {
                        $q->whereNull('date')
                            ->whereBetween('created_at', [$dateFromStr . ' 00:00:00', $dateToStr . ' 23:59:59']);
                    });
            })
            ->get();

        $expenseLookup = [];
        foreach ($expenses as $exp) {
            $d = $exp->date ?: Carbon::parse($exp->created_at)->toDateString();
            $expenseLookup[$exp->add_by][$d][] = $exp;
        }

        // 4. Locations (cast user_id to string to utilize index)
        $locations = DB::table('user_locations')
            ->whereIn('user_id', $userIdStrings)
            ->whereBetween('created_at', [$dateFromStr . ' 00:00:00', $dateToStr . ' 23:59:59'])
            ->orderBy('created_at')
            ->get(['user_id', 'latitude', 'longitude', 'created_at']);

        $locationLookup = [];
        foreach ($locations as $loc) {
            $d = Carbon::parse($loc->created_at)->toDateString();
            $locationLookup[$loc->user_id][$d][] = $loc;
        }

        $sr = 1;
        $batch = 0;

        foreach ($users as $user) {
            $userState = strtolower(trim($user->state ?? ''));
            $rateKey = $userState . '_' . $user->role_id;
            $ratePerKm = $rateMap[$rateKey] ?? $fallbackRateMap[$user->role_id] ?? 0.0;

            $cursor = $from->copy();
            while ($cursor->lte($to)) {
                $currDate = $cursor->toDateString();

                // Attendance
                $dayAtts = $attendanceLookup[$user->id][$currDate] ?? [];
                $firstAtt = !empty($dayAtts) ? $dayAtts[0] : null;
                $lastAtt = !empty($dayAtts) ? end($dayAtts) : null;

                $clockIn = $firstAtt ? Carbon::parse($firstAtt->clockIn)->format('h:i A') : '-';
                $clockOut = ($lastAtt && $lastAtt->clockOut) ? Carbon::parse($lastAtt->clockOut)->format('h:i A') : '-';
                $travelType = $firstAtt ? ($firstAtt->work_mode ?? '-') : '-';

                // KM Covered
                $dayLocs = $locationLookup[(string) $user->id][$currDate] ?? [];
                $kmCovered = 0.0;
                if (!empty($dayLocs) && !empty($dayAtts)) {
                    $validPoints = [];
                    foreach ($dayLocs as $pt) {
                        $capturedAt = Carbon::parse($pt->created_at);
                        foreach ($dayAtts as $shift) {
                            $shiftStart = Carbon::parse($shift->clockIn);
                            $shiftEnd = $shift->clockOut ? Carbon::parse($shift->clockOut) : Carbon::parse($currDate . ' 23:59:59');
                            if ($capturedAt->betweenIncluded($shiftStart, $shiftEnd)) {
                                $validPoints[] = $pt;
                                break;
                            }
                        }
                    }
                    $kmCovered = $this->calculateTravelDistanceKm($validPoints);
                } elseif (!empty($dayLocs)) {
                    $kmCovered = $this->calculateTravelDistanceKm($dayLocs);
                }

                $travelCost = round($kmCovered * $ratePerKm, 2);

                // Expenses
                $dayExps = $expenseLookup[$user->id][$currDate] ?? [];
                $meetingExpense = 0.0;
                $milestoneExpense = 0.0;
                $miscExpense = 0.0;
                $nightStay = 0.0;
                $otherRemarks = [];
                $statuses = [];

                foreach ($dayExps as $exp) {
                    if (strtolower(trim((string) ($exp->title ?? ''))) === 'travel expence') {
                        continue;
                    }

                    $price = (float) ($exp->price ?? 0);
                    $type = strtolower((string) ($exp->type ?? 'other'));
                    $title = strtolower((string) ($exp->title ?? ''));

                    if ($type === 'meeting' || (empty($exp->type) && str_contains($title, 'meeting'))) {
                        $meetingExpense += $price;
                    } elseif ($type === 'milestone' || (empty($exp->type) && str_contains($title, 'milestone'))) {
                        $milestoneExpense += $price;
                    } elseif ($type === 'night' || (empty($exp->type) && str_contains($title, 'night'))) {
                        $nightStay += $price;
                    } else {
                        // Other / Misc Expense
                        $miscExpense += $price;
                        $rawTitle = !empty($exp->title) ? trim($exp->title) : (!empty($exp->description) ? trim($exp->description) : 'Other Expense');
                        $otherRemarks[] = "{$rawTitle} (₹{$price})";
                    }

                    if (!empty($exp->status)) {
                        $statuses[] = trim($exp->status);
                    }
                }

                $meetingExpense = round($meetingExpense, 2);
                $milestoneExpense = round($milestoneExpense, 2);
                $miscExpense = round($miscExpense, 2);
                $nightStay = round($nightStay, 2);

                $totalClaim = round($travelCost + $nightStay + $meetingExpense + $milestoneExpense + $miscExpense, 2);

                $remarks = !empty($otherRemarks) ? implode(', ', $otherRemarks) : '-';

                // Status
                $uniqueStatuses = array_values(array_unique($statuses));
                if (!empty($uniqueStatuses)) {
                    $lowerStatuses = array_map('strtolower', $uniqueStatuses);
                    if (in_array('pending', $lowerStatuses, true) || in_array('recent', $lowerStatuses, true)) {
                        $approvalStatus = 'Pending';
                    } elseif (count($uniqueStatuses) === 1) {
                        $approvalStatus = ucfirst($uniqueStatuses[0]);
                    } else {
                        $approvalStatus = implode(', ', array_map('ucfirst', $uniqueStatuses));
                    }
                } else {
                    $approvalStatus = $totalClaim > 0 ? 'Pending' : '-';
                }

                fputcsv($handle, [
                    $sr++,
                    $user->user_name,
                    $currDate,
                    $clockIn,
                    $clockOut,
                    $travelType,
                    $kmCovered,
                    $ratePerKm,
                    $travelCost,
                    $nightStay,
                    null, // DA / Home Rate show null
                    $meetingExpense,
                    $milestoneExpense,
                    $miscExpense,
                    $totalClaim,
                    $remarks,
                    $approvalStatus,
                ]);

                $batch++;
                if ($this->progressCallback && $batch % 100 === 0) {
                    call_user_func($this->progressCallback, 100);
                }

                $cursor->addDay();
            }
        }

        if ($this->progressCallback && $batch % 100 !== 0) {
            call_user_func($this->progressCallback, $batch % 100);
        }
    }

    private function calculateTravelDistanceKm(array $points): float
    {
        $minMeters = 50;
        $maxSpeedKmh = 130;
        $totalMeters = 0.0;
        $previous = null;

        foreach ($points as $point) {
            $lat = (float) $point->latitude;
            $lng = (float) $point->longitude;
            if (!is_finite($lat) || !is_finite($lng) || ($lat == 0.0 && $lng == 0.0)) {
                continue;
            }

            $capturedAt = Carbon::parse($point->created_at);
            if ($previous === null) {
                $previous = ['lat' => $lat, 'lng' => $lng, 'at' => $capturedAt];
                continue;
            }

            $meters = $this->haversineDistanceKm($previous['lat'], $previous['lng'], $lat, $lng) * 1000;
            $seconds = $capturedAt->getTimestamp() - $previous['at']->getTimestamp();

            if ($meters < $minMeters) {
                continue;
            }

            $speedKmh = $seconds > 0 ? ($meters / 1000) / ($seconds / 3600) : INF;
            if ($speedKmh > $maxSpeedKmh) {
                continue;
            }

            $totalMeters += $meters;
            $previous = ['lat' => $lat, 'lng' => $lng, 'at' => $capturedAt];
        }

        return round($totalMeters / 1000, 2);
    }

    private function haversineDistanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }
}
