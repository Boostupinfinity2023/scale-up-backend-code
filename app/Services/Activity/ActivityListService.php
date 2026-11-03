<?php

namespace App\Services\Activity;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Traits\UserHierarchy;

class ActivityListService
{
    private const ACTIVITY_CACHE_TTL = 3600;

    public function getActivities($request)
    {
        $limit = $request->input('limit', 10);
        $page = $request->input('page', 1);
        $offset = ($page - 1) * $limit;

        /* ================= FILTER ================= */
        $filters = $request->input('filter', []);

        $activityType = $filters['activity_type'] ?? $request->activity_type ?? null;
        $search = $filters['search'] ?? $request->search ?? null;
        $paymentStatus = $filters['payment_status'] ?? $request->payment_status ?? null;

        /* ================= BASE QUERY ================= */
        $baseQuery = DB::table('activities as a')
            ->leftJoin('users as u', 'a.created_by', '=', 'u.id')
            ->leftJoin('companies as bp', 'a.bill_paid_by_id', '=', 'bp.id');

        $baseQuery = UserHierarchy::applyUserScope(
            $baseQuery,
            'u'
        );

        /* ================= APPLY FILTER ================= */
        if (!empty($activityType)) {
            $baseQuery->where('a.activity_type', $activityType);
        }

        if (!empty($search)) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('a.customer_name', 'like', "%$search%")
                    ->orWhere('a.phone_number', 'like', "%$search%")
                    ->orWhere('a.meeting_title', 'like', "%$search%");
            });
        }

        if (!empty($filters['created_by'])) {
            $createdById = $filters['created_by'];
            $baseQuery->where('a.created_by', $createdById);
        }

        if (!empty($filters['state'])) {
            $state = $filters['state'];
            $baseQuery->where('a.state', $state);
        }

        if (!empty($filters['city'])) {
            $city = $filters['city'];
            $baseQuery->where('a.city', $city);
        }

        if (!empty($filters['meeting_date'])) {
            $meetingDate = $filters['meeting_date'];
            $baseQuery->whereDate('a.meeting_date', $meetingDate);
        }

        if (!empty($paymentStatus)) {
            $baseQuery->where('a.payment_status', $paymentStatus);
        }

        if (!empty($filters['from_date'])) {
            $baseQuery->whereDate('a.created_at', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $baseQuery->whereDate('a.created_at', '<=', $filters['to_date']);
        }

        /* ================= TOTAL ================= */
        $total = (clone $baseQuery)
            ->select(DB::raw('COUNT(DISTINCT a.id) as total'))
            ->value('total');

        /* ================= FETCH DATA ================= */
        $activities = $baseQuery
            ->select(
                'a.id',
                'a.activity_type',
                'a.customer_name',
                'a.phone_number',
                'a.meeting_title',
                'a.meeting_type',
                'a.meeting_date',
                'a.cost',
                'a.billing_amount',
                'a.bill_paid_by',
                'a.payment_status',
                'a.customer_role',
                'a.district',
                'a.image',
                'a.created_at',
                'u.user_name as created_by',
                'bp.owner_name as bill_paid_by_name',

                // attendees count
                DB::raw("(SELECT COUNT(*) FROM activity_attendees at WHERE at.activity_id = a.id) as attendees")
            )
            ->orderByDesc('a.id')
            ->offset($offset)
            ->limit($limit)
            ->get();


        $meetingIds = $activities
            ->where('activity_type', 'meeting')
            ->pluck('id')
            ->toArray();

        $dealersGrouped = [];
        if (!empty($meetingIds)) {
            $dealers = DB::table('activity_dealers as ad')
                ->leftJoin('companies as du', 'ad.dealer_id', '=', 'du.id')
                ->select(
                    'ad.activity_id',
                    'ad.dealer_id',
                    'ad.created_at',
                    'du.owner_name as dealer_name',
                )
                ->whereIn('ad.activity_id', $meetingIds)
                ->get();

            // Group by activity_id
            foreach ($dealers as $dealer) {
                $dealersGrouped[$dealer->activity_id][] = $dealer;
            }
        }

        /* ================= FORMAT DATA ================= */
        $activities = $activities->map(function ($item) use ($dealersGrouped) {

            $dealersPreview = null;
            if ($item->activity_type === 'meeting') {
                $allDealers = $dealersGrouped[$item->id] ?? [];
                $totalDealers = count($allDealers);
                $visibleDealers = array_slice($allDealers, 0, 10);

                $dealersPreview = [
                    'total' => $totalDealers,
                    'more' => max(0, $totalDealers - 10),  // count for "+N more"
                    'dealers' => array_map(fn($d) => [
                        'dealer_id' => $d->dealer_id,
                        'dealer_name' => $d->dealer_name,
                        'created_at' => $d->created_at,
                    ], $visibleDealers),
                ];
            }



            switch ($item->activity_type) {
                case 'meeting':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'Meetings',
                        'title' => $item->meeting_title,
                        'meeting_type' => $item->meeting_type,
                        'date' => $item->meeting_date,
                        'billing_amount' => $item->billing_amount,
                        'bill_paid_by' => $item->bill_paid_by,
                        'bill_paid_by_name' => $item->bill_paid_by_name,
                        'payment_status' => $item->payment_status,
                        'attendees' => $item->attendees,
                        'dealers' => $dealersPreview,
                        'image' => $item->image,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                case 'expert_camp':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'Ask The Expert Camp',
                        'attendees' => $item->attendees,
                        'image' => $item->image,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                case 'milestone':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'Milestone Celebration',
                        'customer_name' => $item->customer_name,
                        'phone' => $item->phone_number,
                        'cost' => $item->cost,
                        'customer_role' => $item->customer_role,
                        'district' => $item->district,
                        'image' => $item->image,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                case 'green_certificate':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'GO Green Certificate',
                        'customer_name' => $item->customer_name,
                        'phone' => $item->phone_number,
                        'customer_role' => $item->customer_role,
                        'district' => $item->district,
                        'image' => $item->image,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                case 'rim_test':
                case 'weight_test':
                    return $this->formatTestListItem($item);

                default:
                    return (array) $item;
            }
        });

        /* ================= RESPONSE ================= */
        return [
            'status' => 'success',
            'message' => 'list',
            'data' => $activities,
            'meta' => [
                'total' => (int) $total,
                'active_page' => (int) $page,
                'limit' => (int) $limit,
                'pages' => $limit > 0 ? (int) ceil($total / $limit) : 0
            ]
        ];
    }

    public function getActivity($id)
    {
        return Cache::remember(
            $this->activityCacheKey($id),
            self::ACTIVITY_CACHE_TTL,
            fn() => $this->fetchActivity($id)
        );
    }

    private function fetchActivity($id)
    {
        $query = DB::table('activities as a')
            ->leftJoin('users as u', 'a.created_by', '=', 'u.id')
            ->leftJoin('companies as bp', 'a.bill_paid_by_id', '=', 'bp.id')
            ->select(
                'a.id',
                'a.activity_type',
                'a.customer_name',
                'a.phone_number',
                'a.address',
                'a.city',
                'a.state',
                'a.pincode',
                'a.is_social_shared',
                'a.social_link',
                'a.meeting_date',
                'a.meeting_title',
                'a.meeting_type',
                'a.description',
                'a.cost',
                'a.billing_amount',
                'a.bill_paid_by',
                'a.bill_paid_by_id',
                'a.payment_status',
                'a.gifts_used',
                'a.gift_quantity',
                'a.customer_role',
                'a.district',
                'a.image',
                'a.created_at',
                'u.user_name as created_by',
                'bp.owner_name as bill_paid_by_name',
                'bp.phone as bill_paid_by_phone',
                'bp.cmp_id as bill_paid_by_code'
            )
            ->where('a.id', $id);

        $query = UserHierarchy::applyUserScope($query, 'u');

        $activity = $query->first();

        if (!$activity) {
            return [
                'status' => 'error',
                'message' => 'Activity not found',
                'data' => [],
                'code' => 404,
            ];
        }

        $data = match ($activity->activity_type) {
            'meeting' => $this->formatMeeting($activity),
            'expert_camp' => $this->formatExpertCamp($activity),
            'milestone' => $this->formatMilestone($activity),
            'green_certificate' => $this->formatGreenCertificate($activity),
            'rim_test' => $this->formatTestActivity($activity, 'Rim Test'),
            'weight_test' => $this->formatTestActivity($activity, 'Weight Test'),
            default => (array) $activity,
        };

        return [
            'status' => 'success',
            'message' => 'Activity fetched successfully.',
            'data' => $data,
        ];
    }

    private function activityCacheKey($id): string
    {
        $userId = auth()->id() ?? 'guest';

        return implode(':', [
            'activity',
            'detail',
            $id,
            'viewer',
            $userId,
        ]);
    }

    private function formatMeeting($activity): array
    {
        return [
            'id' => $activity->id,
            'activity_type' => $activity->activity_type,
            'activity_label' => 'Meetings',
            'date' => $activity->meeting_date,
            'title' => $activity->meeting_title,
            'meeting_type' => $activity->meeting_type,
            'billing_amount' => $activity->billing_amount,
            'gifts_used' => $activity->gifts_used,
            'gift_quantity' => $activity->gift_quantity,
            'bill_paid_by' => $activity->bill_paid_by,
            'bill_paid_by_dealer' => $this->billPaidByDealer($activity),
            'payment_status' => $activity->payment_status,
            'created_by' => $activity->created_by,
            'created_at' => $activity->created_at,
            'image' => $activity->image,
            'dealers' => $this->getDealers($activity->id),
            'attendees' => $this->getAttendees($activity->id),
        ];
    }

    private function formatExpertCamp($activity): array
    {
        return [
            'id' => $activity->id,
            'activity_type' => $activity->activity_type,
            'activity_label' => 'Ask The Expert Camp',
            'description' => $activity->description,
            'created_by' => $activity->created_by,
            'created_at' => $activity->created_at,
            'image' => $activity->image,
            'dealers' => $this->getDealers($activity->id),
            'attendees' => $this->getAttendees($activity->id),
        ];
    }

    private function formatMilestone($activity): array
    {
        return [
            'id' => $activity->id,
            'activity_type' => $activity->activity_type,
            'activity_label' => 'Milestone Celebration',
            'customer' => $this->customerDetail($activity),
            'is_social_shared' => (bool) $activity->is_social_shared,
            'social_link' => $activity->social_link,
            'cost' => $activity->cost,
            'customer_role' => $activity->customer_role,
            'district' => $activity->district,
            'created_by' => $activity->created_by,
            'created_at' => $activity->created_at,
            'image' => $activity->image,
        ];
    }

    private function formatGreenCertificate($activity): array
    {
        return [
            'id' => $activity->id,
            'activity_type' => $activity->activity_type,
            'activity_label' => 'GO Green Certificate',
            'customer' => $this->customerDetail($activity),
            'is_social_shared' => (bool) $activity->is_social_shared,
            'social_link' => $activity->social_link,
            'customer_role' => $activity->customer_role,
            'district' => $activity->district,
            'created_by' => $activity->created_by,
            'created_at' => $activity->created_at,
            'image' => $activity->image,
        ];
    }

    private function formatTestListItem($item): array
    {
        return [
            'id' => $item->id,
            'activity_type' => $item->activity_type,
            'activity_label' => $item->activity_type === 'weight_test' ? 'Weight Test' : 'Rim Test',
            'customer_name' => $item->customer_name,
            'phone' => $item->phone_number,
            'customer_role' => $item->customer_role,
            'district' => $item->district,
            'image' => $item->image,
            'image_url' => $this->imageUrl($item->image),
            'created_by' => $item->created_by,
            'created_at' => $item->created_at,
        ];
    }

    private function formatTestActivity($activity, string $label): array
    {
        return [
            'id' => $activity->id,
            'activity_type' => $activity->activity_type,
            'activity_label' => $label,
            'customer_name' => $activity->customer_name,
            'phone' => $activity->phone_number,
            'customer_role' => $activity->customer_role,
            'district' => $activity->district,
            'image' => $activity->image,
            'image_url' => $this->imageUrl($activity->image),
            'created_by' => $activity->created_by,
            'created_at' => $activity->created_at,
        ];
    }

    private function imageUrl(?string $image): ?string
    {
        if (blank($image)) {
            return null;
        }

        $image = ltrim($image, '/');
        $parts = explode('/', $image, 2);

        if (count($parts) === 2) {
            return route('image', [
                'folderName' => $parts[0],
                'fileName' => $parts[1],
            ]);
        }

        return route('image', [
            'folderName' => 'activities',
            'fileName' => $image,
        ]);
    }

    private function customerDetail($activity): array
    {
        return [
            'name' => $activity->customer_name,
            'phone' => $activity->phone_number,
            'address' => $activity->address,
            'city' => $activity->city,
            'state' => $activity->state,
            'pincode' => $activity->pincode,
        ];
    }

    private function getDealers($activityId): array
    {
        return DB::table('activity_dealers as ad')
            ->leftJoin('companies as c', 'ad.dealer_id', '=', 'c.id')
            ->where('ad.activity_id', $activityId)
            ->select(
                'ad.dealer_id',
                'c.owner_name as name',
                'c.phone',
                'c.cmp_id as code'
            )
            ->get()
            ->map(fn($d) => [
                'dealer_id' => $d->dealer_id,
                'name' => $d->name,
                'phone' => $d->phone,
                'code' => $d->code,
            ])
            ->values()
            ->toArray();
    }

    private function getAttendees($activityId): array
    {
        return DB::table('activity_attendees')
            ->where('activity_id', $activityId)
            ->select('name', 'phone')
            ->get()
            ->map(fn($a) => [
                'name' => $a->name,
                'phone' => $a->phone,
            ])
            ->values()
            ->toArray();
    }

    private function billPaidByDealer($activity): ?array
    {
        if ($activity->bill_paid_by !== 'dealer' || empty($activity->bill_paid_by_id)) {
            return null;
        }

        return [
            'dealer_id' => $activity->bill_paid_by_id,
            'name' => $activity->bill_paid_by_name,
            'phone' => $activity->bill_paid_by_phone,
            'code' => $activity->bill_paid_by_code,
        ];
    }

    public function getActivitiesApp($request)
    {
        $limit = $request->input('limit', 10);
        $page = $request->input('page', 1);
        $offset = ($page - 1) * $limit;

        /* ================= FILTER ================= */
        $filters = $request->input('filter', []);

        $activityType = $filters['activity_type'] ?? $request->activity_type ?? null;
        $search = $filters['search'] ?? $request->search ?? null;
        $paymentStatus = $filters['payment_status'] ?? $request->payment_status ?? null;

        /* ================= BASE QUERY ================= */
        $baseQuery = DB::table('activities as a')
            ->leftJoin('users as u', 'a.created_by', '=', 'u.id');

        /* ================= APPLY FILTER ================= */
        if (!empty($activityType)) {
            $baseQuery->where('a.activity_type', $activityType);
        }

        $baseQuery->where('a.created_by', auth()->id());

        if (!empty($filters['dateRange']['from']) && !empty($filters['dateRange']['to'])) {
            $from = $filters['dateRange']['from'];
            $to = $filters['dateRange']['to'];

            $baseQuery->where(function ($q) use ($from, $to) {
                $q->whereBetween(DB::raw('DATE(a.meeting_date)'), [$from, $to])
                    ->orWhereBetween(DB::raw('DATE(a.created_at)'), [$from, $to]);
            });
        }
        if (!empty($search)) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('a.customer_name', 'like', "%$search%")
                    ->orWhere('a.phone_number', 'like', "%$search%")
                    ->orWhere('a.meeting_title', 'like', "%$search%");
            });
        }

        if (!empty($paymentStatus)) {
            $baseQuery->where('a.payment_status', $paymentStatus);
        }

        /* ================= TOTAL ================= */
        $total = (clone $baseQuery)
            ->select(DB::raw('COUNT(DISTINCT a.id) as total'))
            ->value('total');

        /* ================= FETCH DATA ================= */
        $activities = $baseQuery
            ->select(
                'a.id',
                'a.activity_type',
                'a.customer_name',
                'a.phone_number',
                'a.meeting_title',
                'a.meeting_type',
                'a.meeting_date',
                'a.cost',
                'a.billing_amount',
                'a.payment_status',
                'a.customer_role',
                'a.district',
                'a.image',
                'a.created_at',
                'u.user_name as created_by',

                // attendees count
                DB::raw("(SELECT COUNT(*) FROM activity_attendees at WHERE at.activity_id = a.id) as attendees")
            )
            ->orderByDesc('a.id')
            ->offset($offset)
            ->limit($limit)
            ->get();

        /* ================= FORMAT DATA ================= */
        $activities = $activities->map(function ($item) {

            switch ($item->activity_type) {

                case 'meeting':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'Meetings',
                        'title' => $item->meeting_title,
                        'meeting_type' => $item->meeting_type,
                        'date' => $item->meeting_date,
                        'billing_amount' => $item->billing_amount,
                        'payment_status' => $item->payment_status,
                        'attendees' => $item->attendees,
                        'image' => $item->image,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                case 'expert_camp':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'Ask The Expert Camp',
                        'attendees' => $item->attendees,
                        'image' => $item->image,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                case 'milestone':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'Milestone Celebration',
                        'customer_name' => $item->customer_name,
                        'phone' => $item->phone_number,
                        'cost' => $item->cost,
                        'customer_role' => $item->customer_role,
                        'district' => $item->district,
                        'image' => $item->image,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                case 'green_certificate':
                    return [
                        'id' => $item->id,
                        'activity_label' => 'GO Green Certificate',
                        'customer_name' => $item->customer_name,
                        'phone' => $item->phone_number,
                        'customer_role' => $item->customer_role,
                        'district' => $item->district,
                        'image' => $item->image,
                        'created_by' => $item->created_by,
                        'created_at' => $item->created_at
                    ];

                case 'rim_test':
                case 'weight_test':
                    return $this->formatTestListItem($item);

                default:
                    return (array) $item;
            }
        });

        /* ================= RESPONSE ================= */
        return [
            'status' => 'success',
            'message' => 'list',
            'data' => $activities,
            'meta' => [
                'total' => (int) $total,
                'active_page' => (int) $page,
                'limit' => (int) $limit,
                'pages' => $limit > 0 ? (int) ceil($total / $limit) : 0
            ]
        ];
    }
}