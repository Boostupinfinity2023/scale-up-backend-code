<?php

namespace App\Services\Dealer;

use Illuminate\Support\Facades\DB;
use App\Models\Dealer\DealerOrder;
use App\Traits\UserHierarchy;

class Listservices
{
    public function list($request)
    {
        try {
            $page = $request->page ?? 1;
            $limit = $request->limit ?? 10;
            $sort_col = $request->sort_col ?? 'id';
            $sort_dir = $request->sort_dir ?? 'desc';

            $query = DealerOrder::query()
                ->leftJoin('companies', 'dealer_order.dealer_id', '=', 'companies.id')
                ->leftJoin('users', 'dealer_order.created_by', '=', 'users.id')
                ->select(
                    'dealer_order.*',
                    'companies.owner_name as dealer_name',
                    'companies.email as dealer_email',
                    'users.user_name as created_by'
                );

            // Apply hierarchy scope
            $query = UserHierarchy::applyUserScope($query, 'users');

            // Apply filters
            $filter = $request->filter ?? $request->input('filter', []);
            if (is_string($filter)) {
                $filter = json_decode($filter, true) ?? [];
            }

            if (!empty($filter['id'])) {
                $query->where('dealer_order.id', $filter['id']);
            }

            if (!empty($filter['dealer_id'])) {
                $query->where('dealer_order.dealer_id', $filter['dealer_id']);
            }

            if (!empty($filter['dealer_name'])) {
                $dealerName = trim($filter['dealer_name']);
                $query->where(function ($q) use ($dealerName) {
                    $q->where('companies.owner_name', 'like', "%{$dealerName}%")
                        ->orWhere('companies.company_name', 'like', "%{$dealerName}%");
                });
            }

            if (!empty($filter['created_by'])) {
                $createdBy = trim($filter['created_by']);
                $query->where(function ($q) use ($createdBy) {
                    $q->where('users.user_name', 'like', "%{$createdBy}%");
                    if (is_numeric($createdBy)) {
                        $q->orWhere('dealer_order.created_by', $createdBy);
                    }
                });
            }

            if (!empty($filter['expected_date'])) {
                if (is_array($filter['expected_date'])) {
                    if (!empty($filter['expected_date']['from']) && !empty($filter['expected_date']['to'])) {
                        $query->whereBetween('dealer_order.expected_date', [
                            $filter['expected_date']['from'],
                            $filter['expected_date']['to']
                        ]);
                    }
                } else {
                    $query->whereDate('dealer_order.expected_date', $filter['expected_date']);
                }
            }

            if (
                !empty($filter['dateRange']['from']) &&
                !empty($filter['dateRange']['to'])
            ) {
                $query->whereBetween('dealer_order.expected_date', [
                    $filter['dateRange']['from'],
                    $filter['dateRange']['to']
                ]);
            }

            if (
                !empty($filter['created_at']['from']) &&
                !empty($filter['created_at']['to'])
            ) {
                $query->whereBetween('dealer_order.created_at', [
                    $filter['created_at']['from'] . ' 00:00:00',
                    $filter['created_at']['to'] . ' 23:59:59'
                ]);
            }

            if (!empty($filter['search'])) {
                $search = trim($filter['search']);
                $query->where(function ($q) use ($search) {
                    $q->where('companies.owner_name', 'like', "%{$search}%")
                        ->orWhere('companies.company_name', 'like', "%{$search}%")
                        ->orWhere('companies.cmp_id', 'like', "%{$search}%")
                        ->orWhere('users.user_name', 'like', "%{$search}%")
                        ->orWhere('dealer_order.id', 'like', "%{$search}%");
                });
            }

            $total = $query->count();

            if ($sort_col === 'id') {
                $sort_col = 'dealer_order.id';
            }

            $orders = $query->skip(($page - 1) * $limit)
                ->take($limit)
                ->orderBy($sort_col, $sort_dir)
                ->get();

            // Eager-load sections for each order
            $orders->load('sections');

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


    public function listApp($request)
    {
        try {
            $page = $request->page ?? 1;
            $limit = $request->limit ?? 10;

            $query = DealerOrder::query()
                ->leftJoin('companies', 'dealer_order.dealer_id', '=', 'companies.id')
                ->leftJoin('users', 'dealer_order.created_by', '=', 'users.id')
                ->where('dealer_order.created_by', auth()->id())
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

            $filter = $request->filter ?? $request->input('filter', []);
            if (is_string($filter)) {
                $filter = json_decode($filter, true) ?? [];
            }

            if (!empty($filter['search'])) {
                $search = trim($filter['search']);

                $query->where(function ($q) use ($search) {
                    $q->where('companies.owner_name', 'like', "%{$search}%")
                        ->orWhere('companies.email', 'like', "%{$search}%")
                        ->orWhere('companies.phone', 'like', "%{$search}%")
                        ->orWhere('companies.city', 'like', "%{$search}%");
                });
            }

            if (!empty($filter['dealer_name'])) {
                $dealerName = trim($filter['dealer_name']);
                $query->where(function ($q) use ($dealerName) {
                    $q->where('companies.owner_name', 'like', "%{$dealerName}%")
                        ->orWhere('companies.company_name', 'like', "%{$dealerName}%");
                });
            }

            if (!empty($filter['expected_date'])) {
                if (is_array($filter['expected_date'])) {
                    if (!empty($filter['expected_date']['from']) && !empty($filter['expected_date']['to'])) {
                        $query->whereBetween('dealer_order.expected_date', [
                            $filter['expected_date']['from'],
                            $filter['expected_date']['to']
                        ]);
                    }
                } else {
                    $query->whereDate('dealer_order.expected_date', $filter['expected_date']);
                }
            }

            // Apply date range filter on expected_date
            if (
                isset($filter['dateRange']) &&
                !empty($filter['dateRange']['from']) &&
                !empty($filter['dateRange']['to'])
            ) {
                $from = $filter['dateRange']['from'];
                $to = $filter['dateRange']['to'];

                $query->whereBetween('dealer_order.expected_date', [$from, $to]);
            }

            $total = $query->count();

            $orders = $query
                ->orderBy('dealer_order.expected_date', 'desc')
                ->skip(($page - 1) * $limit)
                ->take($limit)
                ->get();

            // Eager-load sections for each order
            $orders->load('sections');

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
}
