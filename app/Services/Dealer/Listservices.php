<?php

namespace App\Services\Dealer;

use App\Models\Dealer\DealerOrder;
use App\Traits\UserHierarchy;

class Listservices
{
    /*
    |--------------------------------------------------------------------------
    | WEIGHT CONVERSION MAP (MT)
    |--------------------------------------------------------------------------
    */

    private const WEIGHT_MAP = [
        '6 MM'  => ['piece' => 0.002664, 'bdl' => 0.085248],
        '8 MM'  => ['piece' => 0.004740, 'bdl' => 0.085320],
        '10 MM' => ['piece' => 0.007404, 'bdl' => 0.088848],
        '12 MM' => ['piece' => 0.010656, 'bdl' => 0.085248],
        '16 MM' => ['piece' => 0.018960, 'bdl' => 0.094800],
        '20 MM' => ['piece' => 0.029640, 'bdl' => 0.088920],
        '25 MM' => ['piece' => 0.040602, 'bdl' => 0.081204],
        '28 MM' => ['piece' => 0.057960, 'bdl' => 0.057960],
        '32 MM' => ['piece' => 0.075850, 'bdl' => 0.075850],
    ];

    /*
    |--------------------------------------------------------------------------
    | LIST
    |--------------------------------------------------------------------------
    */

    public function list($request)
    {
        try {

            $page = $request->page ?? 1;
            $limit = $request->limit ?? 10;

            $sort_col = $request->sort_col ?? 'id';
            $sort_dir = strtolower($request->sort_dir ?? 'desc');

            // Validate sorting direction
            if (!in_array($sort_dir, ['asc', 'desc'])) {
                $sort_dir = 'desc';
            }

            // Allowed sorting columns
            $allowedSortColumns = [
                'id' => 'dealer_order.id',
                'expected_date' => 'dealer_order.expected_date',
                'created_at' => 'dealer_order.created_at',
            ];

            $sort_col = $allowedSortColumns[$sort_col]
                ?? 'dealer_order.id';

            $query = DealerOrder::query()
                ->leftJoin(
                    'companies',
                    'dealer_order.dealer_id',
                    '=',
                    'companies.id'
                )
                ->leftJoin(
                    'users',
                    'dealer_order.created_by',
                    '=',
                    'users.id'
                )
                ->select(
                    'dealer_order.*',
                    'companies.owner_name as dealer_name',
                    'companies.email as dealer_email',
                    'users.user_name as created_by'
                );

            // Apply hierarchy scope
             $loginUser = auth()->user();
            if ($loginUser->role_id != 8) {
                $query = UserHierarchy::applyUserScope(
                    $query,
                    'users'
                );
            }
            // Preserve an unfiltered, hierarchy-scoped query for dashboard KPIs.
            $kpiBaseQuery = clone $query;

            // Apply filters
            $filter = $request->filter ?? $request->input('filter', []);

            if (is_string($filter)) {
                $filter = json_decode($filter, true) ?? [];
            }

            if (!is_array($filter)) {
                $filter = [];
            }

            // ID filter
            if (!empty($filter['id'])) {
                $query->where(
                    'dealer_order.id',
                    $filter['id']
                );
            }

            // Dealer ID filter
            if (!empty($filter['dealer_id'])) {
                $query->where(
                    'dealer_order.dealer_id',
                    $filter['dealer_id']
                );
            }

            // Dealer name filter
            if (!empty($filter['dealer_name'])) {

                $dealerName = trim($filter['dealer_name']);

                $query->where(function ($q) use ($dealerName) {

                    $q->where(
                        'companies.owner_name',
                        'like',
                        "%{$dealerName}%"
                    )
                    ->orWhere(
                        'companies.company_name',
                        'like',
                        "%{$dealerName}%"
                    );

                });
            }

            // Created by filter
            if (!empty($filter['created_by'])) {

                $createdBy = trim($filter['created_by']);

                $query->where(function ($q) use ($createdBy) {

                    $q->where(
                        'users.user_name',
                        'like',
                        "%{$createdBy}%"
                    );

                    if (is_numeric($createdBy)) {
                        $q->orWhere(
                            'dealer_order.created_by',
                            $createdBy
                        );
                    }

                });
            }

            // Expected date filter
            if (!empty($filter['expected_date'])) {

                if (is_array($filter['expected_date'])) {

                    if (
                        !empty($filter['expected_date']['from']) &&
                        !empty($filter['expected_date']['to'])
                    ) {

                        $query->whereBetween(
                            'dealer_order.expected_date',
                            [
                                $filter['expected_date']['from'],
                                $filter['expected_date']['to']
                            ]
                        );

                    }

                } else {

                    $query->whereDate(
                        'dealer_order.expected_date',
                        $filter['expected_date']
                    );

                }
            }

            // Date range filter
            if (
                !empty($filter['dateRange']['from']) &&
                !empty($filter['dateRange']['to'])
            ) {

                $query->whereBetween(
                    'dealer_order.expected_date',
                    [
                        $filter['dateRange']['from'],
                        $filter['dateRange']['to']
                    ]
                );

            }

            // Created at filter
            if (
                !empty($filter['created_at']['from']) &&
                !empty($filter['created_at']['to'])
            ) {

                $query->whereBetween(
                    'dealer_order.created_at',
                    [
                        $filter['created_at']['from'] . ' 00:00:00',
                        $filter['created_at']['to'] . ' 23:59:59'
                    ]
                );

            }

            // Search filter
            if (!empty($filter['search'])) {

                $search = trim($filter['search']);

                $query->where(function ($q) use ($search) {

                    $q->where(
                        'companies.owner_name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'companies.company_name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'companies.cmp_id',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'users.user_name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'dealer_order.id',
                        'like',
                        "%{$search}%"
                    );

                });
            }

            // Delivery status filter
            if (!empty($filter['delivery_status'])) {
                $deliveryStatus = trim($filter['delivery_status']);

                if ($deliveryStatus === 'delivered') {
                    $query->where(function ($q) {
                        $q->where('dealer_order.delivery_status', 'delivered')
                            ->orWhere('dealer_order.delivery_status', 'completed');
                    });
                } elseif (in_array($deliveryStatus, ['cancelled', 'canceled'], true)) {
                    $query->where(function ($q) {
                        $q->where('dealer_order.delivery_status', 'cancelled')
                            ->orWhere('dealer_order.delivery_status', 'canceled');
                    });
                } elseif ($deliveryStatus === 'pending') {
                    $query->where(function ($q) {
                        $q->whereNull('dealer_order.delivery_status')
                            ->orWhere('dealer_order.delivery_status', '')
                            ->orWhere('dealer_order.delivery_status', 'pending');
                    });
                } else {
                    $query->where('dealer_order.delivery_status', $deliveryStatus);
                }
            }

            $total = $query->count();

            // Pagination and sorting
            $orders = $query
                ->orderBy($sort_col, $sort_dir)
                ->skip(($page - 1) * $limit)
                ->take($limit)
                ->get();

            // Load sections
            $orders->load('sections');

            // Calculate total order quantity
            $orders = $this->calculateTotalOrderQuantity($orders);

            // KPI calculations
            $kpi = [
                'pending' => 0,
                'dispatched' => 0,
                'partially_dispatched' => 0,
                'delivered' => 0,
                'cancelled' => 0,
            ];

            // Separate KPI array for all status cards.
            $kpi = [
                'pending' => (clone $kpiBaseQuery)->where(function ($q) {
                    $q->whereNull('dealer_order.delivery_status')
                        ->orWhere('dealer_order.delivery_status', '')
                        ->orWhere('dealer_order.delivery_status', 'pending');
                })->count(),
                'dispatched' => (clone $kpiBaseQuery)->where('dealer_order.delivery_status', 'dispatched')->count(),
                'partially_dispatched' => (clone $kpiBaseQuery)->where('dealer_order.delivery_status', 'partially_dispatched')->count(),
                'delivered' => (clone $kpiBaseQuery)->where(function ($q) {
                    $q->where('dealer_order.delivery_status', 'delivered')
                        ->orWhere('dealer_order.delivery_status', 'completed');
                })->count(),
                'cancelled' => (clone $kpiBaseQuery)->where(function ($q) {
                    $q->where('dealer_order.delivery_status', 'cancelled')
                        ->orWhere('dealer_order.delivery_status', 'canceled');
                })->count(),
            ];

            return [
                'status'  => 'success',
                'message' => 'Order list',
                'data'    => $orders,
                'kpi'     => $kpi,
                'meta'    => [
                    'total'       => $total,
                    'active_page' => (int) $page,
                    'limit'       => (int) $limit,
                    'pages'       => ceil($total / $limit)
                ],
            ];

        } catch (\Throwable $th) {

            throw $th;

        }
    }

    /*
    |--------------------------------------------------------------------------
    | LIST APP
    |--------------------------------------------------------------------------
    */

    public function listApp($request)
    {
        try {

            $page = $request->page ?? 1;
            $limit = $request->limit ?? 10;

            $query = DealerOrder::query()
                ->leftJoin(
                    'companies',
                    'dealer_order.dealer_id',
                    '=',
                    'companies.id'
                )
                ->leftJoin(
                    'users',
                    'dealer_order.created_by',
                    '=',
                    'users.id'
                )
                ->where(
                    'dealer_order.created_by',
                    auth()->id()
                )
                ->select(
                    'dealer_order.*',
                    'companies.owner_name as dealer_name',
                    'companies.email as dealer_email',
                    'companies.phone as dealer_phone',
                    'companies.state as dealer_state',
                    'companies.city as dealer_city',
                    'companies.pincode as dealer_pin',
                    'companies.address as dealer_address',
                    'users.user_name as created_by'
                );

            // Apply filters
            $filter = $request->filter ?? $request->input('filter', []);

            if (is_string($filter)) {
                $filter = json_decode($filter, true) ?? [];
            }

            if (!is_array($filter)) {
                $filter = [];
            }

            // Search filter
            if (!empty($filter['search'])) {

                $search = trim($filter['search']);

                $query->where(function ($q) use ($search) {

                    $q->where(
                        'companies.owner_name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'companies.email',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'companies.phone',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhere(
                        'companies.city',
                        'like',
                        "%{$search}%"
                    );

                });
            }

            // Dealer name filter
            if (!empty($filter['dealer_name'])) {

                $dealerName = trim($filter['dealer_name']);

                $query->where(function ($q) use ($dealerName) {

                    $q->where(
                        'companies.owner_name',
                        'like',
                        "%{$dealerName}%"
                    )
                    ->orWhere(
                        'companies.company_name',
                        'like',
                        "%{$dealerName}%"
                    );

                });
            }

            // Expected date filter
            if (!empty($filter['expected_date'])) {

                if (is_array($filter['expected_date'])) {

                    if (
                        !empty($filter['expected_date']['from']) &&
                        !empty($filter['expected_date']['to'])
                    ) {

                        $query->whereBetween(
                            'dealer_order.expected_date',
                            [
                                $filter['expected_date']['from'],
                                $filter['expected_date']['to']
                            ]
                        );

                    }

                } else {

                    $query->whereDate(
                        'dealer_order.expected_date',
                        $filter['expected_date']
                    );

                }
            }

            // Date range filter
            if (
                isset($filter['dateRange']) &&
                !empty($filter['dateRange']['from']) &&
                !empty($filter['dateRange']['to'])
            ) {

                $query->whereBetween(
                    'dealer_order.expected_date',
                    [
                        $filter['dateRange']['from'],
                        $filter['dateRange']['to']
                    ]
                );

            }

            $total = $query->count();

            // Pagination
            $orders = $query
                ->orderBy('dealer_order.expected_date', 'desc')
                ->skip(($page - 1) * $limit)
                ->take($limit)
                ->get();

            // Load sections
            $orders->load('sections');

            // Calculate total order quantity
            $orders = $this->calculateTotalOrderQuantity($orders);

            return [
                'status'  => 'success',
                'message' => 'Order list',
                'data'    => $orders,
                'meta'    => [
                    'total'       => $total,
                    'active_page' => (int) $page,
                    'limit'       => (int) $limit,
                    'pages'       => ceil($total / $limit)
                ]
            ];

        } catch (\Throwable $th) {

            throw $th;

        }
    }

    /*
    |--------------------------------------------------------------------------
    | CALCULATE TOTAL ORDER QUANTITY IN MT
    |--------------------------------------------------------------------------
    | MT  = Direct addition
    | BDL = Quantity * Weight per BDL
    | PCS = Quantity * Weight per Piece
    | Wire = Excluded from calculation
    |--------------------------------------------------------------------------
    */

    private function calculateTotalOrderQuantity($orders)
    {
        foreach ($orders as $order) {

            $totalQuantity = 0;
            $isComplete = true;

            foreach ($order->sections as $section) {

                $quantity = (float) $section->quantity;

                $unit = strtoupper(trim($section->unit));

                $size = strtoupper(trim($section->section));
                $size = preg_replace('/\s+/', ' ', $size);

                // Wire excluded from total calculation
                if ($size === 'WIRE') {
                    continue;
                }

                // MT: Direct addition
                if ($unit === 'MT') {

                    $totalQuantity += $quantity;

                }

                // BDL: Convert to MT
                elseif ($unit === 'BDL') {

                    if (!isset(self::WEIGHT_MAP[$size])) {

                        $isComplete = false;
                        continue;

                    }

                    $totalQuantity +=
                        $quantity * self::WEIGHT_MAP[$size]['bdl'];

                }

                // PCS: Convert to MT
                elseif ($unit === 'PCS') {

                    if (!isset(self::WEIGHT_MAP[$size])) {

                        $isComplete = false;
                        continue;

                    }

                    $totalQuantity +=
                        $quantity * self::WEIGHT_MAP[$size]['piece'];

                }

                // Unsupported unit
                else {

                    $isComplete = false;

                }
            }

            // Set calculated quantity
            $order->setAttribute(
                'total_order_quantity',
                $isComplete ? number_format($totalQuantity, 6, '.', '') : null
            );
        }

        return $orders;
    }
}
