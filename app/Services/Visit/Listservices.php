<?php

namespace App\Services\Visit;

use Illuminate\Support\Facades\DB;

class Listservices
{
    public function visit_info($visit_id = null)
    {
        $query = DB::table('visit_schedules')
            ->where('visit_schedules.id', $visit_id)
            ->leftJoin('users as assigned_to', 'assigned_to.id', '=', 'visit_schedules.user_id')
            ->leftJoin('users as created_by', 'created_by.id', '=', 'visit_schedules.created_by')
            ->leftJoin('lead_comments', function ($join) {
                $join->on('lead_comments.source_id', '=', 'visit_schedules.id')
                    ->whereNull('lead_comments.parent_id')
                    ->where('lead_comments.source_type', 'visit');
            })
            ->select(
                'visit_schedules.id',
                'visit_schedules.reference_type',
                'visit_schedules.visit_type',
                'visit_schedules.visit_mode',
                'visit_schedules.location',
                'visit_schedules.followup_date_from',
                'visit_schedules.time',
                'visit_schedules.priority',
                'lead_comments.id as comment_id',
                'lead_comments.comment as comment',
                'assigned_to.user_name as assigned_person_name',
                'assigned_to.email as assigned_to_email',
                'created_by.user_name as created_by_name',
                'created_by.email as created_by_email'
            )->get();

        return [
            'status' => 'success',
            'data' => $query,
            'message' => 'Visit info fetch successfully.'
        ];
    }

    public function visit_comment_info($visit_id = null)
    {
        // STEP 1: Get visit
        $visit = DB::table('visit_schedules')
            ->where('visit_schedules.id', $visit_id)
            ->leftJoin('users as assigned_to', 'assigned_to.id', '=', 'visit_schedules.user_id')
            ->leftJoin('users as created_by', 'created_by.id', '=', 'visit_schedules.created_by')
            ->select(
                'visit_schedules.*',
                'assigned_to.user_name as assigned_person_name',
                'assigned_to.email as assigned_to_email',
                'created_by.user_name as created_by_name',
                'created_by.email as created_by_email'
            )
            ->first();

        // STEP 2: Get comments
        $comments = DB::table('lead_comments')
            ->leftJoin('users', 'users.id', '=', 'lead_comments.added_by')
            ->where('lead_comments.source_id', $visit_id)
            ->where('lead_comments.source_type', 'visit')
            ->select(
                'lead_comments.id',
                'lead_comments.parent_id',
                'lead_comments.comment',
                'lead_comments.created_at',
                'users.user_name as added_by_name'
            )
            ->get();

        $grouped = [];

        // STEP 3: Parent comments
        foreach ($comments as $c) {
            if ($c->parent_id === null) {
                $grouped[$c->id] = [
                    'comment' => [
                        'id' => $c->id,
                        'comment' => $c->comment,
                        'created_at' => $c->created_at,
                        'added_by_name' => $c->added_by_name,

                        // ✅ ADD THESE
                        'visit_type' => $visit->visit_type,
                        'visit_mode' => $visit->visit_mode,
                        'reference_type' => $visit->reference_type,
                    ],
                    'replies' => []
                ];
            }
        }

        // STEP 4: Replies
        foreach ($comments as $c) {
            if ($c->parent_id !== null && isset($grouped[$c->parent_id])) {
                $grouped[$c->parent_id]['replies'][] = [
                    'id' => $c->id,
                    'parent_id' => $c->parent_id,
                    'comment' => $c->comment,
                    'created_at' => $c->created_at,
                    'added_by_name' => $c->added_by_name,

                    //  ADD HERE ALSO
                    'visit_type' => $visit->visit_type,
                    'visit_mode' => $visit->visit_mode,
                    'reference_type' => $visit->reference_type,
                ];
            }
        }

        return [
            'success' => true,
            'message' => 'Visit info fetch successfully.',
            'data' => array_values($grouped)

        ];
    }
}
