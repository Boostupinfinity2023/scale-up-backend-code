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
}
