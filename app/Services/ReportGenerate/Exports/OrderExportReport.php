<?php

namespace App\Services\ReportGenerate\Exports;

use Illuminate\Support\Facades\DB;
use App\Traits\UserHierarchy;

class OrderExportReport
{
    private $progressCallback;

    // Fixed section list — matches frontend order
    private const SECTIONS = [
        '6 MM',
        '8 MM',
        '10 MM',
        '12 MM',
        '16 MM',
        '20 MM',
        '25 MM',
        '28 MM',
        '32 MM',
        'Wire',
    ];

    // Weight conversion values in MT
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

    public function __construct($progressCallback = null)
    {
        $this->progressCallback = $progressCallback;
    }

    /*
    |--------------------------------------------------------------------------
    | FILTERS
    |--------------------------------------------------------------------------
    */

    protected function applyFilters($query, array $filters)
    {
        return $query
            ->when(
                !empty($filters['id']),
                fn($q) => $q->where('dealer_order.id', $filters['id'])
            )
            ->when(
                !empty($filters['dealer_id']),
                fn($q) => $q->where('dealer_order.dealer_id', $filters['dealer_id'])
            )
            ->when(
                !empty($filters['dealer_name']),
                function ($q) use ($filters) {
                    $name = trim($filters['dealer_name']);

                    $q->where(function ($sub) use ($name) {
                        $sub->where('companies.owner_name', 'like', "%{$name}%")
                            ->orWhere('companies.company_name', 'like', "%{$name}%");
                    });
                }
            )
            ->when(
                !empty($filters['created_by']),
                function ($q) use ($filters) {
                    $val = trim($filters['created_by']);

                    $q->where(function ($sub) use ($val) {
                        $sub->where('users.user_name', 'like', "%{$val}%");

                        if (is_numeric($val)) {
                            $sub->orWhere('dealer_order.created_by', $val);
                        }
                    });
                }
            )
            ->when(
                !empty($filters['expected_date']),
                function ($q) use ($filters) {
                    if (is_array($filters['expected_date'])) {
                        if (
                            !empty($filters['expected_date']['from']) &&
                            !empty($filters['expected_date']['to'])
                        ) {
                            $q->whereBetween('dealer_order.expected_date', [
                                $filters['expected_date']['from'],
                                $filters['expected_date']['to'],
                            ]);
                        }
                    } else {
                        $q->whereDate(
                            'dealer_order.expected_date',
                            $filters['expected_date']
                        );
                    }
                }
            )
            ->when(
                !empty($filters['dateRange']['from']) &&
                !empty($filters['dateRange']['to']),
                fn($q) => $q->whereBetween('dealer_order.expected_date', [
                    $filters['dateRange']['from'],
                    $filters['dateRange']['to'],
                ])
            )
            ->when(
                !empty($filters['created_at']['from']) &&
                !empty($filters['created_at']['to']),
                fn($q) => $q->whereBetween('dealer_order.created_at', [
                    $filters['created_at']['from'] . ' 00:00:00',
                    $filters['created_at']['to'] . ' 23:59:59',
                ])
            );
    }

    /*
    |--------------------------------------------------------------------------
    | BASE QUERY
    |--------------------------------------------------------------------------
    */

    protected function baseQuery(array $filters)
    {
        $query = DB::table('dealer_order')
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
            );

        UserHierarchy::applyUserScope($query, 'users');

        return $this->applyFilters($query, $filters);
    }

    /*
    |--------------------------------------------------------------------------
    | REPORT QUERY — ONE ROW PER ORDER
    |--------------------------------------------------------------------------
    */

    protected function reportQuery(array $filters)
    {
        return $this->baseQuery($filters)
            ->select(
                'dealer_order.id as order_id',
                'dealer_order.expected_date',
                'dealer_order.remarks',
                'dealer_order.created_at',
                'companies.owner_name as dealer_name',
                'companies.cmp_id as dealer_code',
                'companies.phone as dealer_phone',
                'companies.email as dealer_email',
                'users.user_name as created_by'
            )
            ->orderByDesc('dealer_order.id');
    }

    /*
    |--------------------------------------------------------------------------
    | COUNT FOR PROGRESS
    |--------------------------------------------------------------------------
    */

    public function getCount(array $filters): int
    {
        return $this->baseQuery($filters)
            ->distinct('dealer_order.id')
            ->count('dealer_order.id');
    }

    /*
    |--------------------------------------------------------------------------
    | EXPORT
    |--------------------------------------------------------------------------
    */

    public function export($handle, array $filters): void
    {
        // CSV headers
        $sectionHeaders = self::SECTIONS;

        fputcsv($handle, array_merge(
            [
                'Sr No',
                'Order ID',
                'Dealer Name',
                'Dealer Code',
                'Dealer Phone',
                'Dealer Email',
                'Expected Delivery Date',
            ],
            $sectionHeaders,
            [
                'Total Order Quantity (MT)',
                'Remarks',
                'Created By',
                'Created At',
            ]
        ));

        $sr = 1;

        $this->reportQuery($filters)
            ->chunk(300, function ($orders) use ($handle, &$sr) {

                // Get order IDs
                $orderIds = $orders->pluck('order_id')->toArray();

                // Fetch all sections in one query
                $rawSections = DB::table('order_section_quantities')
                    ->whereIn('order_id', $orderIds)
                    ->get();

                $sectionMap = [];
                $totalQuantityMap = [];
                $invalidQuantityMap = [];

                foreach ($rawSections as $sec) {

                    $qty = (float) $sec->quantity;

                    $unit = strtoupper(trim($sec->unit));

                    $size = strtoupper(trim($sec->section));
                    $size = preg_replace('/\s+/', ' ', $size);

                    // Save section display value for CSV
                    $displayQty = rtrim(
                        rtrim((string) $sec->quantity, '0'),
                        '.'
                    );

                    $sectionMap[$sec->order_id][$sec->section] =
                        $displayQty . ' ' . $sec->unit;

                    /*
                    |--------------------------------------------------------------------------
                    | WIRE EXCLUDED FROM TOTAL CALCULATION
                    |--------------------------------------------------------------------------
                    | Wire will still appear in its CSV column.
                    */

                    if ($size === 'WIRE') {
                        continue;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | CALCULATE TOTAL QUANTITY IN MT
                    |--------------------------------------------------------------------------
                    */

                    // If unit is MT, add directly
                    if ($unit === 'MT') {

                        $totalQuantityMap[$sec->order_id] =
                            ($totalQuantityMap[$sec->order_id] ?? 0) + $qty;

                    }

                    // If unit is BDL, convert using weight per BDL
                    elseif ($unit === 'BDL') {

                        if (!isset(self::WEIGHT_MAP[$size])) {

                            $invalidQuantityMap[$sec->order_id] = true;
                            continue;
                        }

                        $weight = self::WEIGHT_MAP[$size]['bdl'];

                        $totalQuantityMap[$sec->order_id] =
                            ($totalQuantityMap[$sec->order_id] ?? 0)
                            + ($qty * $weight);

                    }

                    // If unit is PCS, convert using weight per piece
                    elseif ($unit === 'PCS') {

                        if (!isset(self::WEIGHT_MAP[$size])) {

                            $invalidQuantityMap[$sec->order_id] = true;
                            continue;
                        }

                        $weight = self::WEIGHT_MAP[$size]['piece'];

                        $totalQuantityMap[$sec->order_id] =
                            ($totalQuantityMap[$sec->order_id] ?? 0)
                            + ($qty * $weight);

                    }

                    // Unsupported units
                    else {

                        $invalidQuantityMap[$sec->order_id] = true;
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | WRITE CSV ROWS
                |--------------------------------------------------------------------------
                */

                foreach ($orders as $order) {

                    $orderSections =
                        $sectionMap[$order->order_id] ?? [];

                    // Section-wise columns
                    $sectionValues = array_map(
                        fn($sec) => $orderSections[$sec] ?? '',
                        self::SECTIONS
                    );

                    // Calculate final total in MT
                    $totalOrderQuantity =
                        isset($invalidQuantityMap[$order->order_id])
                            ? ''
                            : number_format(
                                $totalQuantityMap[$order->order_id] ?? 0,
                                6,
                                '.',
                                ''
                            );

                    fputcsv($handle, array_merge(
                        [
                            $sr++,
                            $order->order_id,
                            $order->dealer_name ?? 'N/A',
                            $order->dealer_code ?? 'N/A',
                            $order->dealer_phone ?? 'N/A',
                            $order->dealer_email ?? 'N/A',
                            $order->expected_date ?? 'N/A',
                        ],
                        $sectionValues,
                        [
                            $totalOrderQuantity,
                            $order->remarks ?? '',
                            $order->created_by ?? 'N/A',
                            $order->created_at,
                        ]
                    ));
                }

                // Progress callback
                if ($this->progressCallback) {
                    call_user_func(
                        $this->progressCallback,
                        count($orders)
                    );
                }
            });
    }
}
