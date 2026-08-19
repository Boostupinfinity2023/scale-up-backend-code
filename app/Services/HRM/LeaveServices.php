<?php

namespace App\Services\HRM;

use App\Models\HRM\Leave;
use App\Services\Media\moveBucket;
use App\Traits\UserHierarchy;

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
            UserHierarchy::applyUserScope($query);

            $filters = $request->filter ?? [];

            if (isset($filters['user_id']) && !empty($filters['user_id'])) {
                $query->where('users.user_name', $filters['user_id']); // if using username
            }

            if (!empty($filters['leave_type'])) {
                $query->where('usr_leaves.leave_type', $filters['leave_type']);
            }

            if (!empty($filters['from_date']) && !empty($filters['to_date'])) {
                $query->whereBetween('usr_leaves.from_date', [$filters['from_date'], $filters['to_date'] . ' 23:59:59']);
            }

            if (!empty($filters['leave_duration'])) {
                $query->where('usr_leaves.leave_duration', $filters['leave_duration']);
            }

            if (!empty($filters['status'])) {
                $query->where('usr_leaves.status', $filters['status']);
            }

            $total = (clone $query)->count();

            $orders = $query->skip(($page - 1) * $limit)
                ->take($limit)
                ->orderBy('usr_leaves.id', 'desc')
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

            $query = Leave::query()
                ->leftJoin('users', 'usr_leaves.user_id', '=', 'users.id')
                ->where('usr_leaves.user_id', auth()->id())
                ->select(
                    'usr_leaves.*',
                    'users.user_name as user_name',
                );

            $filters = $request->filter ?? [];

            if (
                !empty($filters['dateRange']['from']) &&
                !empty($filters['dateRange']['to'])
            ) {
                $from = $filters['dateRange']['from'];
                $to = $filters['dateRange']['to'];

                $query->where(function ($q) use ($from, $to) {
                    $q->whereBetween('usr_leaves.from_date', [$from, $to])
                        ->orWhereBetween('usr_leaves.to_date', [$from, $to])
                        ->orWhere(function ($q2) use ($from, $to) {
                            // handles leaves spanning across range
                            $q2->where('usr_leaves.from_date', '<=', $from)
                                ->where('usr_leaves.to_date', '>=', $to);
                        });
                });
            }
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
                $move = (new moveBucket())->tmp_to_moveBucket($data['attachmant'], 'leaves/');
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

    public function approve($data)
    {
        try {

            $leave = Leave::findOrFail($data['id']);

            $leave->status = $data['status'];

            $leave->save();

            return $leave;
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
