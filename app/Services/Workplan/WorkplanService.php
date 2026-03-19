<?php

namespace App\Services\Workplan;

use App\Models\Workplan;

class WorkplanService
{
    public function index($request)
    {
        try {
            $limit  = $request->limit ?? 10;
            $page   = $request->page ?? 1;

            $query = Workplan::query()
                ->leftJoin('users', 'users.id', '=', 'usr_work_plans.user_id')
                ->select(
                    'usr_work_plans.*',
                    'users.user_name as user_name',
                    'users.email as user_email'
                );

            if ($request->filled('user_id')) {
                $query->where('usr_work_plans.user_id', $request->user_id);
            }

            if ($request->filled('state')) {
                $query->where('usr_work_plans.state', $request->state);
            }

            if ($request->filled('city')) {
                $query->where('usr_work_plans.city', $request->city);
            }

            if ($request->filled('date')) {
                $query->whereDate('usr_work_plans.date', $request->date);
            }

            $result = $query->paginate($limit, ['*'], 'page', $page);

            return [
                'message'     => 'Workplan fetched successfully',
                'data'        => $result->items(),
                'meta'        => [
                    'total'       => $result->total(),
                    'active_page' => $result->currentPage(),
                    'limit'       => $result->perPage(),
                    'pages'       => $result->lastPage(),
                ],
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function create($data)
    {
        try {
            $data['created_by'] = auth()->id();
            $workplan = Workplan::create($data);
            return $workplan;
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
