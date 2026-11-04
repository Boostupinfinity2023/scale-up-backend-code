<?php

namespace App\Services\Expense;

use App\Models\Expense\ExpenseModules;
use App\Traits\UserHierarchy;
use Illuminate\Support\Facades\DB;
use App\Services\Media\MediaService;
use Exception;
use App\Repositories\KPI\kpi;
use Carbon\Carbon;

class ExpenseService
{
    public function list_main()
    {
        try {
            $allInput = request()->all();
            $filters = request()->input('filter') ?? $allInput['filter'] ?? $allInput;

            // 1. User filter is required: without user data not show
            $userId = $filters['user'] ?? $filters['user_id'] ?? request()->input('user') ?? request()->input('user_id');

            if (empty($userId)) {
                return [
                    'status' => 'success',
                    'message' => 'User filter is required. Please select a user to view expense records.',
                    'data' => [],
                    'meta' => [
                        'user_required' => true,
                        'total' => 0,
                    ],
                    'summary' => [
                        'total_km' => 0,
                        'total_travel_cost' => 0,
                        'total_meeting_expense' => 0,
                        'total_milestone_expense' => 0,
                        'total_misc_expense' => 0,
                        'total_night_stay' => 0,
                        'total_claim' => 0,
                    ]
                ];
            }

            // Verify user exists and apply user hierarchy scope
            $userQuery = DB::table('users')->where('id', $userId);
            if (auth()->check()) {
                $userQuery = UserHierarchy::applyUserScope($userQuery, 'users');
            }
            $user = $userQuery->first();

            if (!$user) {
                return [
                    'status' => 'error',
                    'message' => 'User not found or access denied.',
                    'data' => [],
                ];
            }

            // 2. Date filter: By default current month date range show
            $dateRange = $filters['dateRange'] ?? null;
            $rawFrom = $dateRange['from'] ?? $filters['from'] ?? request()->get('from') ?? null;
            $rawTo = $dateRange['to'] ?? $filters['to'] ?? request()->get('to') ?? null;

            $now = Carbon::now();
            $dateFrom = $rawFrom ? Carbon::parse($rawFrom)->startOfDay() : $now->copy()->startOfMonth()->startOfDay();
            $dateTo = $rawTo ? Carbon::parse($rawTo)->endOfDay() : $now->copy()->endOfMonth()->endOfDay();

            if ($dateFrom->gt($dateTo)) {
                $temp = $dateFrom;
                $dateFrom = $dateTo->copy()->startOfDay();
                $dateTo = $temp->copy()->endOfDay();
            }

            $dateFromStr = $dateFrom->toDateString();
            $dateToStr = $dateTo->toDateString();

            // 7. Rate per KM (₹): rate come from set_rates according to user state and role
            $ratePerKm = 0.0;
            $userState = trim($user->state ?? '');
            $userRoleId = $user->role_id ?? null;

            if (!empty($userState) && !empty($userRoleId)) {
                $rateRecord = DB::table('set_rates')
                    ->where('entries_type', 'km')
                    ->whereRaw('LOWER(TRIM(state)) = ?', [strtolower($userState)])
                    ->where('role_id', $userRoleId)
                    ->first();
                if ($rateRecord) {
                    $ratePerKm = (float) $rateRecord->amount;
                }
            }

            if ($ratePerKm == 0.0 && !empty($userRoleId)) {
                $fallbackRate = DB::table('set_rates')
                    ->where('entries_type', 'km')
                    ->where('role_id', $userRoleId)
                    ->first();
                if ($fallbackRate) {
                    $ratePerKm = (float) $fallbackRate->amount;
                }
            }

            // Prefetch Attendance records for user in date range
            $attendances = DB::table('attendance_sheet')
                ->where('usr_id', $userId)
                ->whereBetween('clockIn', [$dateFromStr . ' 00:00:00', $dateToStr . ' 23:59:59'])
                ->orderBy('clockIn')
                ->get();

            $attendanceByDate = [];
            foreach ($attendances as $att) {
                $d = Carbon::parse($att->clockIn)->toDateString();
                if (!isset($attendanceByDate[$d])) {
                    $attendanceByDate[$d] = [];
                }
                $attendanceByDate[$d][] = $att;
            }

            // Prefetch Expenses for user in date range
            $expenses = DB::table('cmp_expense')
                ->where('add_by', $userId)
                ->where(function ($query) use ($dateFromStr, $dateToStr) {
                    $query->whereBetween('date', [$dateFromStr, $dateToStr])
                        ->orWhere(function ($q) use ($dateFromStr, $dateToStr) {
                            $q->whereNull('date')
                                ->whereBetween('created_at', [$dateFromStr . ' 00:00:00', $dateToStr . ' 23:59:59']);
                        });
                })
                ->get();

            $expensesByDate = [];
            foreach ($expenses as $exp) {
                $d = $exp->date ?: Carbon::parse($exp->created_at)->toDateString();
                if (!isset($expensesByDate[$d])) {
                    $expensesByDate[$d] = [];
                }
                $expensesByDate[$d][] = $exp;
            }

            // Prefetch Expense Images from file_buckets
            $expenseIds = $expenses->pluck('id')->filter()->unique()->toArray();
            $imagesByExpenseId = [];
            if (!empty($expenseIds)) {
                $fileBuckets = DB::table('file_buckets')
                    ->where('ref_table', 'cmp_expense')
                    ->whereIn('ref_id', $expenseIds)
                    ->get();

                $baseUrl = rtrim(config('app.file_bucket_base_url') ?: 'https://mrh.boostupinfinity.com/scale-up-backend-code/storage/app/private/', '/') . '/';

                foreach ($fileBuckets as $fb) {
                    $isPublic = ($fb->storage_type ?? null) === 'public' || str_starts_with($fb->file_name, 'activities/');
                    $url = $isPublic
                        ? asset('storage/' . ltrim($fb->file_name, '/'))
                        : route('media.private', ['hash_id' => $fb->hash_id]);

                    $imagesByExpenseId[$fb->ref_id][] = [
                        'id'          => $fb->id,
                        'expense_id'  => $fb->ref_id,
                        'file_name'   => $fb->file_name,
                        'hash_id'     => $fb->hash_id,
                        'type'        => $fb->type,
                        'size'        => $fb->size,
                        'url'         => $url,
                        'public_url'  => asset('storage/' . ltrim($fb->file_name, '/')),
                        'private_url' => $baseUrl . ltrim($fb->file_name, '/'),
                        'is_public'   => $isPublic,
                    ];
                }
            }

            // Also check activities.image for expenses with activity_id
            $activityIds = $expenses->pluck('activity_id')->filter()->unique()->toArray();
            if (!empty($activityIds)) {
                $activities = DB::table('activities')
                    ->whereIn('id', $activityIds)
                    ->whereNotNull('image')
                    ->where('image', '!=', '')
                    ->get()
                    ->keyBy('id');

                foreach ($expenses as $exp) {
                    if (!empty($exp->activity_id) && isset($activities[$exp->activity_id])) {
                        $act = $activities[$exp->activity_id];
                        $actImg = $act->image;
                        $alreadyExists = false;
                        if (!empty($imagesByExpenseId[$exp->id])) {
                            foreach ($imagesByExpenseId[$exp->id] as $existing) {
                                if (($existing['file_name'] ?? '') === $actImg) {
                                    $alreadyExists = true;
                                    break;
                                }
                            }
                        }
                        if (!$alreadyExists) {
                            $imagesByExpenseId[$exp->id][] = [
                                'id'          => 'act_' . $act->id,
                                'expense_id'  => $exp->id,
                                'activity_id' => $act->id,
                                'file_name'   => $actImg,
                                'hash_id'     => base64_encode($actImg),
                                'type'        => 'image/jpeg',
                                'size'        => 0,
                                'url'         => asset('storage/' . ltrim($actImg, '/')),
                                'public_url'  => asset('storage/' . ltrim($actImg, '/')),
                                'private_url' => asset('storage/' . ltrim($actImg, '/')),
                                'is_public'   => true,
                                'is_activity' => true,
                            ];
                        }
                    }
                }
            }

            // Prefetch User Locations for user in date range
            $locations = DB::table('user_locations')
                ->where('user_id', (string) $userId)
                ->whereBetween('created_at', [$dateFromStr . ' 00:00:00', $dateToStr . ' 23:59:59'])
                ->orderBy('created_at')
                ->get(['latitude', 'longitude', 'created_at']);

            $locationsByDate = [];
            foreach ($locations as $loc) {
                $d = Carbon::parse($loc->created_at)->toDateString();
                if (!isset($locationsByDate[$d])) {
                    $locationsByDate[$d] = [];
                }
                $locationsByDate[$d][] = $loc;
            }

            $rows = [];
            $grandKm = 0.0;
            $grandTravelCost = 0.0;
            $grandMeeting = 0.0;
            $grandMilestone = 0.0;
            $grandMisc = 0.0;
            $grandNight = 0.0;
            $grandClaim = 0.0;

            $cursor = $dateFrom->copy();
            while ($cursor->lte($dateTo)) {
                $currDate = $cursor->toDateString();

                // Attendance info
                $dayAtts = $attendanceByDate[$currDate] ?? [];
                $firstAtt = !empty($dayAtts) ? $dayAtts[0] : null;
                $lastAtt = !empty($dayAtts) ? end($dayAtts) : null;

                $clockIn  = $firstAtt ? ($firstAtt->clockIn_address ?? null) : null;
                $clockOut = ($lastAtt && $lastAtt->clockOut_address) ? $lastAtt->clockOut_address : null;
                $travelType = $firstAtt ? ($firstAtt->work_mode ?? '-') : '-';

                // KM Covered
                $dayLocs = $locationsByDate[$currDate] ?? [];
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

                // Expenses for this date
                $dayExps = $expensesByDate[$currDate] ?? [];
                $dayImages = [];
                $meetingExpense = 0.0;
                $milestoneExpense = 0.0;
                $miscExpense = 0.0;
                $nightStay = 0.0;
                $otherRemarks = [];
                $otherExpensesList = [];
                $statuses = [];

                foreach ($dayExps as $exp) {
                    if ($this->isAutoTravelExpense($exp)) {
                        continue;
                    }

                    $price = (float) ($exp->price ?? 0);
                    $type = strtolower((string) ($exp->type ?? 'other'));
                    $title = strtolower((string) ($exp->title ?? ''));

                    // Collect images for this date's expenses
                    $expImages = $imagesByExpenseId[$exp->id] ?? [];
                    foreach ($expImages as $img) {
                        $dayImages[] = array_merge($img, [
                            'expense_id'          => $exp->id,
                            'activity_id'         => $exp->activity_id ?? null,
                            'expense_title'       => $exp->title,
                            'expense_description' => $exp->description,
                            'expense_price'       => $price,
                            'expense_type'        => $exp->type ?? null,
                        ]);
                    }

                    if ($type === 'meeting' || (empty($exp->type) && str_contains($title, 'meeting'))) {
                        $meetingExpense += $price;
                    } elseif ($type === 'milestone' || (empty($exp->type) && str_contains($title, 'milestone'))) {
                        $milestoneExpense += $price;
                    } elseif ($type === 'night' || (empty($exp->type) && str_contains($title, 'night'))) {
                        $nightStay += $price;
                    } else {
                        // Other / Misc Expense: remark will be title and price
                        $miscExpense += $price;
                        $rawTitle = !empty($exp->title) ? trim($exp->title) : (!empty($exp->description) ? trim($exp->description) : 'Other Expense');
                        $otherRemarks[] = "{$rawTitle} (₹{$price})";
                        $otherExpensesList[] = [
                            'id'          => $exp->id ?? null,
                            'activity_id' => $exp->activity_id ?? null,
                            'title'       => $rawTitle,
                            'price'       => $price,
                            'description' => $exp->description ?? null,
                            'images'      => $expImages,
                        ];
                    }

                    if (!empty($exp->status)) {
                        $statuses[] = trim($exp->status);
                    }
                }

                $meetingExpense = round($meetingExpense, 2);
                $milestoneExpense = round($milestoneExpense, 2);
                $miscExpense = round($miscExpense, 2);
                $nightStay = round($nightStay, 2);

                // 13. Total Claim: total of all expense of date
                $totalClaim = round($travelCost + $meetingExpense + $milestoneExpense + $miscExpense + $nightStay, 2);

                // 14. Remarks: title and price of other expenses
                $remarks = !empty($otherRemarks) ? implode(', ', $otherRemarks) : null;

                // 15. Approval Status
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

                $rows[] = [
                    'user_id'           => $user->id,
                    'user_name'         => $user->user_name,
                    'date'              => $currDate,
                    'clockIn_address'   => $clockIn,
                    'clockOut_address'  => $clockOut,
                    'travel_type'       => $travelType,
                    'km_covered'        => $kmCovered,
                    'rate_per_km'       => $ratePerKm,
                    'travel_cost'       => $travelCost,
                    'meeting_expense'   => $meetingExpense,
                    'milestone_expense' => $milestoneExpense,
                    'misc_expense'      => $miscExpense,
                    'night_stay'        => $nightStay,
                    'total_claim'       => $totalClaim,
                    'remarks'           => $remarks,
                    'other_expenses'    => $otherExpensesList,
                    'approval_status'   => $approvalStatus,
                    'images'            => $dayImages,
                    'images_count'      => count($dayImages),
                ];

                $grandKm += $kmCovered;
                $grandTravelCost += $travelCost;
                $grandMeeting += $meetingExpense;
                $grandMilestone += $milestoneExpense;
                $grandMisc += $miscExpense;
                $grandNight += $nightStay;
                $grandClaim += $totalClaim;

                $cursor->addDay();
            }

            // Sort order: default 'asc', support 'desc'
            $sortOrder = strtolower($filters['order'] ?? request()->get('order', 'asc'));
            if ($sortOrder === 'desc') {
                $rows = array_reverse($rows);
            }

            $totalRows = count($rows);
            $limit = (int) ($filters['limit'] ?? request()->get('limit', 0));
            $activePage = (int) ($filters['page'] ?? request()->get('page', 1));

            if ($limit > 0) {
                $pages = (int) ceil($totalRows / $limit);
                $pagedData = array_slice($rows, ($activePage - 1) * $limit, $limit);
            } else {
                $pages = 1;
                $pagedData = $rows;
            }

            return [
                'status' => 'success',
                'message' => 'Main expense list fetched successfully.',
                'data' => $pagedData,
                'meta' => [
                    'total' => $totalRows,
                    'active_page' => $activePage,
                    'limit' => $limit > 0 ? $limit : $totalRows,
                    'pages' => $pages,
                    'date_from' => $dateFromStr,
                    'date_to' => $dateToStr,
                    'user_id' => (int) $userId,
                    'user_name' => $user->user_name,
                    'state' => $user->state,
                    'role_id' => (int) $user->role_id,
                    'rate_per_km' => $ratePerKm,
                ],
                'summary' => [
                    'total_km' => round($grandKm, 2),
                    'total_travel_cost' => round($grandTravelCost, 2),
                    'total_meeting_expense' => round($grandMeeting, 2),
                    'total_milestone_expense' => round($grandMilestone, 2),
                    'total_misc_expense' => round($grandMisc, 2),
                    'total_night_stay' => round($grandNight, 2),
                    'total_claim' => round($grandClaim, 2),
                ],
            ];
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function listMain()
    {
        return $this->list_main();
    }

    /**
     * At midnight, store one travel expense for each user who moved the previous day.
     * Price is that day's kilometres times the user's state and role KM rate.
     */
    public function recordDailyTravelExpenses(?string $date = null): array
    {
        $travelDate = $date
            ? Carbon::parse($date)->timezone('Asia/Kolkata')->toDateString()
            : Carbon::now('Asia/Kolkata')->subDay()->toDateString();

        $userIds = DB::table('user_locations')
            ->whereBetween('created_at', [$travelDate . ' 00:00:00', $travelDate . ' 23:59:59'])
            ->distinct()
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        $created = 0;
        $skipped = 0;

        foreach ($userIds as $userId) {
            $alreadyStored = DB::table('cmp_expense')
                ->where('add_by', $userId)
                ->whereDate('date', $travelDate)
                ->whereRaw('LOWER(TRIM(title)) = ?', ['travel expence'])
                ->exists();

            if ($alreadyStored) {
                $skipped++;
                continue;
            }

            $user = DB::table('users')->where('id', $userId)->first(['id', 'state', 'role_id']);
            if (!$user) {
                $skipped++;
                continue;
            }

            $distanceKm = $this->distanceForUserOnDate($userId, $travelDate);
            if ($distanceKm <= 0) {
                $skipped++;
                continue;
            }

            $midnight = Carbon::parse($travelDate, 'Asia/Kolkata')->startOfDay();

            ExpenseModules::create([
                'title' => 'Travel Expence',
                'type' => 'other',
                'date' => $travelDate,
                'time' => '00:00',
                'price' => round($distanceKm * $this->ratePerKmForUser($user), 2),
                'description' => 'Travel Expence',
                'status' => 'Recent',
                'add_by' => $userId,
                'last_modified_by' => $userId,
                'created_at' => $midnight,
                'updated_at' => $midnight,
            ]);

            $created++;
        }

        return [
            'date' => $travelDate,
            'users' => $userIds->count(),
            'created' => $created,
            'skipped' => $skipped,
        ];
    }

    private function isAutoTravelExpense(object $expense): bool
    {
        return strtolower(trim((string) ($expense->title ?? ''))) === 'travel expence';
    }

    private function ratePerKmForUser(object $user): float
    {
        $userState = trim($user->state ?? '');
        $userRoleId = $user->role_id ?? null;
        $ratePerKm = 0.0;

        if ($userState !== '' && !empty($userRoleId)) {
            $rateRecord = DB::table('set_rates')
                ->where('entries_type', 'km')
                ->whereRaw('LOWER(TRIM(state)) = ?', [strtolower($userState)])
                ->where('role_id', $userRoleId)
                ->first();

            if ($rateRecord) {
                $ratePerKm = (float) $rateRecord->amount;
            }
        }

        if ($ratePerKm == 0.0 && !empty($userRoleId)) {
            $fallbackRate = DB::table('set_rates')
                ->where('entries_type', 'km')
                ->where('role_id', $userRoleId)
                ->first();

            if ($fallbackRate) {
                $ratePerKm = (float) $fallbackRate->amount;
            }
        }

        return $ratePerKm;
    }

    private function distanceForUserOnDate(int $userId, string $date): float
    {
        $dayStart = $date . ' 00:00:00';
        $dayEnd = $date . ' 23:59:59';

        $points = DB::table('user_locations')
            ->where('user_id', (string) $userId)
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->orderBy('created_at')
            ->get(['latitude', 'longitude', 'created_at']);

        $shifts = DB::table('attendance_sheet')
            ->where('usr_id', $userId)
            ->where('clockIn', '<=', $dayEnd)
            ->where(function ($query) use ($dayStart) {
                $query->whereNull('clockOut')
                    ->orWhere('clockOut', '>=', $dayStart);
            })
            ->get(['clockIn', 'clockOut']);

        if ($shifts->isEmpty()) {
            return 0.0;
        }

        $validPoints = [];
        foreach ($points as $point) {
            $capturedAt = Carbon::parse($point->created_at);
            foreach ($shifts as $shift) {
                $start = Carbon::parse($shift->clockIn);
                $end = $shift->clockOut
                    ? Carbon::parse($shift->clockOut)
                    : Carbon::parse($dayEnd);

                if ($capturedAt->betweenIncluded($start, $end)) {
                    $validPoints[] = $point;
                    break;
                }
            }
        }

        return $this->calculateTravelDistanceKm($validPoints);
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

    public function index()
    {
        try {
            $allInput = request()->all();
            // Accept both {"filter": {...}} and flat {"user": ..., "dateRange": ...}
            $filters = request()->post('filter') ?? $allInput['filter'] ?? $allInput;

            $view = request()->get('view') ?? null;
            if ($view === 'kpi') {
                return [
                    'status'  => 'success',
                    'message' => 'expense fetch successfully.',
                    'data'    => [],
                    'meta'    => [],
                    'kpi'     => (new kpi)->expenses(),
                ];
            }

            // ── Build query ──────────────────────────────────────────────────
            $query = DB::table('cmp_expense')
                ->leftJoin('users', 'cmp_expense.add_by', '=', 'users.id')
                ->select(
                    'cmp_expense.*',
                    'users.user_name as add_by_name',
                    'users.email     as add_by_email'
                );

            // ── Filters ──────────────────────────────────────────────────────

            if (!empty($filters['expenseId'])) {
                $query->where('cmp_expense.id', $filters['expenseId']);
            }

            if (!empty($filters['status'])) {
                $query->where('cmp_expense.status', $filters['status']);
            }

            if (!empty($filters['title'])) {
                $query->where('cmp_expense.title', 'like', '%' . trim($filters['title']) . '%');
            }

            if (!empty($filters['user'])) {
                $query->where('cmp_expense.add_by', $filters['user']);
            }

            // Date range: match on `date` column, fall back to `created_at` when date is null
            $dateRange = $filters['dateRange'] ?? null;
            if (!empty($dateRange['from']) && !empty($dateRange['to'])) {
                $dateFrom = $dateRange['from'];
                $dateTo   = $dateRange['to'];

                $query->where(function ($q) use ($dateFrom, $dateTo) {
                    $q->whereBetween('cmp_expense.date', [$dateFrom, $dateTo])
                      ->orWhere(function ($q2) use ($dateFrom, $dateTo) {
                          $q2->whereNull('cmp_expense.date')
                             ->whereBetween('cmp_expense.created_at', [
                                 $dateFrom . ' 00:00:00',
                                 $dateTo   . ' 23:59:59',
                             ]);
                      });
                });
            }

            // ── Hierarchy scope ──────────────────────────────────────────────
            $query = UserHierarchy::applyUserScope($query, 'users');

            // ── Pagination ───────────────────────────────────────────────────
            $page    = (int) ($filters['page']  ?? request()->get('page',  1));
            $perPage = (int) ($filters['limit'] ?? request()->get('limit', 10));

            $total = (clone $query)->count();

            $data = $query
                ->orderByDesc('cmp_expense.id')
                ->offset(($page - 1) * $perPage)
                ->limit($perPage)
                ->get();

            $expenseIds = $data->pluck('id')->filter()->unique()->toArray();
            $imagesByExpenseId = [];
            if (!empty($expenseIds)) {
                $fileBuckets = DB::table('file_buckets')
                    ->where('ref_table', 'cmp_expense')
                    ->whereIn('ref_id', $expenseIds)
                    ->get();

                $baseUrl = rtrim(config('app.file_bucket_base_url') ?: 'https://mrh.boostupinfinity.com/scale-up-backend-code/storage/app/private/', '/') . '/';

                foreach ($fileBuckets as $fb) {
                    $isPublic = ($fb->storage_type ?? null) === 'public' || str_starts_with($fb->file_name, 'activities/');
                    $url = $isPublic
                        ? asset('storage/' . ltrim($fb->file_name, '/'))
                        : route('media.private', ['hash_id' => $fb->hash_id]);

                    $imagesByExpenseId[$fb->ref_id][] = [
                        'id'          => $fb->id,
                        'expense_id'  => $fb->ref_id,
                        'file_name'   => $fb->file_name,
                        'hash_id'     => $fb->hash_id,
                        'type'        => $fb->type,
                        'size'        => $fb->size,
                        'url'         => $url,
                        'public_url'  => asset('storage/' . ltrim($fb->file_name, '/')),
                        'private_url' => $baseUrl . ltrim($fb->file_name, '/'),
                        'is_public'   => $isPublic,
                    ];
                }
            }

            // Also check activities.image for expenses with activity_id
            $activityIds = $data->pluck('activity_id')->filter()->unique()->toArray();
            if (!empty($activityIds)) {
                $activities = DB::table('activities')
                    ->whereIn('id', $activityIds)
                    ->whereNotNull('image')
                    ->where('image', '!=', '')
                    ->get()
                    ->keyBy('id');

                foreach ($data as $item) {
                    if (!empty($item->activity_id) && isset($activities[$item->activity_id])) {
                        $act = $activities[$item->activity_id];
                        $actImg = $act->image;
                        $alreadyExists = false;
                        if (!empty($imagesByExpenseId[$item->id])) {
                            foreach ($imagesByExpenseId[$item->id] as $existing) {
                                if (($existing['file_name'] ?? '') === $actImg) {
                                    $alreadyExists = true;
                                    break;
                                }
                            }
                        }
                        if (!$alreadyExists) {
                            $imagesByExpenseId[$item->id][] = [
                                'id'          => 'act_' . $act->id,
                                'expense_id'  => $item->id,
                                'activity_id' => $act->id,
                                'file_name'   => $actImg,
                                'hash_id'     => base64_encode($actImg),
                                'type'        => 'image/jpeg',
                                'size'        => 0,
                                'url'         => asset('storage/' . ltrim($actImg, '/')),
                                'public_url'  => asset('storage/' . ltrim($actImg, '/')),
                                'private_url' => asset('storage/' . ltrim($actImg, '/')),
                                'is_public'   => true,
                                'is_activity' => true,
                            ];
                        }
                    }
                }
            }

            foreach ($data as $item) {
                $itemImages = $imagesByExpenseId[$item->id] ?? [];
                $item->images = array_map(function ($img) use ($item) {
                    $img['expense_id']          = $item->id;
                    $img['activity_id']         = $item->activity_id ?? null;
                    $img['expense_title']       = $item->title;
                    $img['expense_description'] = $item->description;
                    $img['expense_price']       = (float) ($item->price ?? 0);
                    return $img;
                }, $itemImages);
                $item->images_count = count($item->images);
            }

            return [
                'status'  => 'success',
                'message' => 'Company Expense fetch successfully.',
                'data'    => $data,
                'meta'    => [
                    'total'       => $total,
                    'active_page' => $page,
                    'limit'       => $perPage,
                    'pages'       => $perPage > 0 ? (int) ceil($total / $perPage) : 1,
                ],
            ];
        } catch (Exception $e) {
            throw $e;
        }
    }



    public function expense_kpi()
    {
        $data = ExpenseModules::selectRaw("
            COUNT(*) as total_expense,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
            SUM(amount) as budget_used
        ")->first();

        return [
            'total_expense' => (int)$data->total_expense,
            'approved'      => (int)$data->approved,
            'pending'       => (int)$data->pending,
            'rejected'      => (int)$data->rejected,
            'budget_used'   => (float)$data->budget_used,
        ];
    }


    public function create($data)
    {
        try {
            $data['add_by'] = auth()->user()->id;
            $data['last_modified_by'] = auth()->id();
            DB::beginTransaction();
            $expense = ExpenseModules::create($data);
            $uploaded_tmp_files = [];
            if (isset($data['attachments'])) {
                foreach ($data['attachments'] as $fileName) {
                    $media = (new MediaService)->tmp_to_moveBucket($fileName);

                    if ($media['status']) {
                        $uploaded_tmp_files[] = $media['tmp_path'];
                    }
                    $saved = (new MediaService)->store($media['file_name'], [
                        "size" => $media['size_kb'],
                        "type" => $media['mime_type'],
                        "ref_table" => 'cmp_expense',
                        'ref_id' => $expense->id,
                        "hash" => base64_encode($media['file_name']),
                        "storage_type" => "private",
                        "access_type" => "private"
                    ]);
                }
            }
            foreach ($uploaded_tmp_files as $file) {
                if (file_exists($file)) unlink($file);
            }
            DB::commit();
            return [
                'success' => true,
                'message' => "Expense add successfully.",
                'data' => $expense
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }


    public function update($id, $data)
    {
        try {
            DB::beginTransaction();
            $expense = ExpenseModules::find($id);
            if (!$expense) {
                return [
                    'success' => false,
                    'message' => 'Expense not found.'
                ];
            }

            $old = $expense->toArray();
            $expense->update($data);
            $new = $expense->fresh()->toArray();

            $changes = [];
            foreach ($data as $key => $value) {
                if (($old[$key] ?? null) != ($new[$key] ?? null)) {
                    $changes[] = "{$key} {$old[$key]} to {$new[$key]}";
                }
            }
            $explainText = "Update data: " . implode(", ", $changes);
            (new \App\Services\History())->store([
                'explain_text' => $explainText,
                'reference_to' => "cmp_expense|{$id}"
            ]);
            DB::commit();
            return [
                'success' => true,
                'message' => "Expense Updated Successfully",
                'data' => $expense
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
