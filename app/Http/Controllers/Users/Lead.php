<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Services\Users\Visit_Schedule;
use App\Http\Requests\Visit\VisitCreateRequest;
use App\Http\Requests\Users\UpdateVisitScheduleRequest;

use App\Http\Requests\Users\VisitCommentRequest;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class Lead extends Controller
{
    use \App\Traits\ApiResponse;
    protected $service;

    public function __construct(Visit_Schedule $service)
    {
        $this->service = $service;
    }

    public function update_shifting_schedule_app(UpdateVisitScheduleRequest $request, int $id)
    {
        try {
            $visit = $this->service->update(
                $id,
                $request->only([
                    'purpose',
                    'visit_mode',
                    'location',
                    'followup_date_from',
                    'followup_date_to',
                    'time',
                    'priority',
                    'user_id',
                ])
            );

            return $this->successResponse(
                $visit['data'],
                $visit['message'] ?? "request successfully execute.",
                201
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }
    public function update_shifting_schedule(UpdateVisitScheduleRequest $request, int $id)
    {
        try {
            $visit = $this->service->update(
                $id,
                $request->only([
                    'purpose',
                    'location',
                    'followup_date_from',
                    'followup_date_to',
                    'time',
                    'priority',
                    'user_id',
                ])
            );

            return $this->successResponse(
                $visit['data'],
                $visit['message'] ?? "request successfully execute.",
                201
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }


    public function create_visits(VisitCreateRequest $request)
    {
        try {
            $validated = $request->validated();

            if (isset($validated[0]) === false) {
                $validated = [$validated];
            }

            $result = [];

            foreach ($validated as $visitData) {
                $result[] = $this->service->createVisit($visitData);
            }

            return $this->successResponse(
                $result,
                "Visit(s) created successfully.",
                201
            );
        } catch (\Exception $e) {
            // dd($e);
            throw $e;
        }
    }



    public function create_comment(VisitCommentRequest $request, $visit_id)
    {
        try {

            $result = $this->service->createComment($request->validated(), $visit_id);

            return $this->successResponse(
                $result,
                "Comment added successfully.",
                201
            );
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function getReplies(Request $request)
    {
        $parentId  = $request->input('parent_id'); // required
        $perPage   = $request->input('per_page', 10);
        $page      = $request->input('page', 1);

        $offset = ($page - 1) * $perPage;

        /* ================= TOTAL REPLIES ================= */
        $total = DB::table('lead_comments')
            ->where('parent_id', $parentId)
            ->count();

        /* ================= FETCH REPLIES ================= */
        $replies = DB::table('lead_comments as lc')
            ->leftJoin('users as u', 'lc.added_by', '=', 'u.id')
            ->where('lc.parent_id', $parentId)
            ->select(
                'lc.id',
                'lc.parent_id',
                'lc.comment',
                'lc.created_at',
                'u.id as user_id',
                'u.user_name'
            )
            ->orderBy('lc.created_at', 'asc') // replies usually oldest first
            ->offset($offset)
            ->limit($perPage)
            ->get();

        /* ================= HAS MORE ================= */
        $hasMore = ($offset + $perPage) < $total;

        return $this->successResponse(
            $replies,
            "Replies fetched successfully",
            200,
            [
                'total_record' => $total,
                'has_more'     => $hasMore
            ]
        );
    }
}
