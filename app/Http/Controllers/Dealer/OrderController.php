<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dealer\OrderCreateRequest;
use App\Models\Dealer\DealerOrder;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    use ApiResponse;

    public function list(Request $request)
    {
        try {
            $orders = (new \App\Services\Dealer\Listservices())->list($request);
            return $this->successResponse(
                $orders['data'],
                'Order list',
                200,
                $orders['meta']
            );
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    public function listapp(Request $request)
    {
        try {
            $orders = (new \App\Services\Dealer\Listservices())->listApp($request);
            return $this->successResponse(
                $orders['data'],
                'Order list',
                200,
                $orders['meta']
            );
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    public function create(OrderCreateRequest $request)
    {
        try {
            $data = $request->validated();

            $data['created_by'] = auth()->id();
            $order = DealerOrder::create($data);

            return $this->successResponse(
                $order,
                'Order created successfully',
                200
            );
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}
