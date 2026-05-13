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

            $total = $query->count();

            $orders = $query->skip(($page - 1) * $limit)
                ->take($limit)
                ->orderBy($sort_col, $sort_dir)
                ->get();

            return [
                'status' => 'success',
                'message' => 'Order list',
                'data' => $orders,
                'meta' => [
                    'total' => $total,
                    'active_page' => (int) $page,
                    'limit' => (int) $limit,
                    'pages' => ceil($total / $limit)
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

            if (!empty($request->filter['search'])) {
                $search = $request->filter['search'];

                $query->where(function ($q) use ($search) {
                    $q->where('companies.owner_name', 'like', "%{$search}%")
                        ->orWhere('companies.email', 'like', "%{$search}%")
                        ->orWhere('companies.phone', 'like', "%{$search}%")
                        ->orWhere('companies.city', 'like', "%{$search}%");
                });
            }
            //  APPLY DATE RANGE FILTER
            if (
                isset($request->filter['dateRange']) &&
                !empty($request->filter['dateRange']['from']) &&
                !empty($request->filter['dateRange']['to'])
            ) {
                $from = $request->filter['dateRange']['from'];
                $to = $request->filter['dateRange']['to'];

                $query->whereBetween('dealer_order.date', [$from, $to]);
            }

            $total = $query->count();

            $orders = $query
                ->orderBy('dealer_order.date', 'desc') //  optional but recommended
                ->skip(($page - 1) * $limit)
                ->take($limit)
                ->get();

            return [
                'status' => 'success',
                'message' => 'Order list',
                'data' => $orders,
                'meta' => [
                    'total' => $total,
                    'active_page' => (int) $page,
                    'limit' => (int) $limit,
                    'pages' => ceil($total / $limit)
                ]
            ];
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}
