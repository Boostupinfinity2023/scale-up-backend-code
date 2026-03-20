<?php

namespace App\Services\Dealer;

use Illuminate\Support\Facades\DB;
use App\Models\Dealer\DealerOrder;

class Listservices
{
    public function list($request)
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
                    'users.user_name as created_by'
                );

            $total = $query->count();

            $orders = $query->skip(($page - 1) * $limit)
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
