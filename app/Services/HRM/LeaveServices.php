<?php

namespace App\Services\HRM;

use App\Models\HRM\Leave;
use App\Services\Media\moveBucket;

class LeaveServices
{

    public function list($request)
    {
        try {

            $page = $request->page ?? 1;
            $limit = $request->limit ?? 10;

            $query = Leave::query()
                ->leftJoin('users', 'usr_leaves.user_id', '=', 'users.id')
                ->select(
                    'usr_leaves.*',
                    'users.user_name as user_name',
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


    public function create($data)
    {
        try {
            if (isset($data['attachmant']) && !empty($data['attachmant'])) {
                $move = (new moveBucket())->tmp_to_moveBucket($data['attachmant'], 'leaves');
                if (!$move['status']) {
                    return $move;
                }
                $data['attachmant'] = 'leaves/' . $move['file_name'];
            }

            if (!isset($data['user_id']) || empty($data['user_id'])) {
                $data['user_id'] = auth()->id();
            }

            $leave = Leave::create($data);
            return [
                "data" => $leave,
                "message" => "Leave created successfully",
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
