<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dealer\OrderCreateRequest;
use App\Models\Dealer\DealerOrder;
use App\Models\Dealer\OrderSectionQuantity;
use App\Services\Notification\DueNotificationService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
                $orders['meta'],
                $orders['kpi'],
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
            DB::beginTransaction();

            // Create the main order record
            $order = DealerOrder::create([
                'dealer_id'       => $request->dealer_id,
                'expected_date'   => $request->expected_date,
                'remarks'         => $request->remarks,
                'delivery_status' => 'pending',
                'created_by'      => auth()->id(),
            ]);

            // Insert each section into order_section_quantities
            $sections = [];
            foreach ($request->sections as $section) {
                $sections[] = [
                    'order_id' => $order->id,
                    'section'  => $section['section'],
                    'quantity' => $section['quantity'],
                    'unit'     => $section['unit'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            OrderSectionQuantity::insert($sections);

            DB::commit();

            // Return order with sections
            $order->load('sections');

            return $this->successResponse(
                $order,
                'Order created successfully',
                200
            );
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function updateDeliveryStatus(Request $request, $id, DueNotificationService $notifications)
    {
        $validated = $request->validate([
            'delivery_status' => 'required|in:pending,dispatched,partially_dispatched,completed,cancelled',
        ]);

        $order = DealerOrder::find($id);
        if (!$order) {
            return $this->errorResponse('Order not found.', 404);
        }

        $labels = [
            'pending' => 'Order pending',
            'dispatched' => 'Order dispatched',
            'partially_dispatched' => 'Partially dispatched',
            'completed' => 'Delivery completed',
            'cancelled' => 'Order Cancelled',
        ];

        $nextStatus = $validated['delivery_status'];
        if (($order->delivery_status ?: 'pending') === $nextStatus) {
            return $this->successResponse($order, 'Delivery status is already ' . $labels[$nextStatus]);
        }

        $order->delivery_status = $nextStatus;
        $order->save();

        $notifications->notifyDeliveryStatus($order, $labels[$nextStatus]);

        return $this->successResponse($order, 'Delivery status updated');
    }
}
