<?php

namespace App\Services\Users;

use App\Models\Users\Visit_Schedule as Visit_Schedule_module;
use App\Models\Leads\LeadComment;
use App\Models\Users\Visit_requirement;
use Illuminate\Support\Facades\DB;
use App\Services\Lead\LeadLogService;
use App\Services\Visit\VisitNotification;
use App\Services\Location\VisitLocationService;
use App\Services\Visit\VisitImageServices;
class Visit_Schedule
{
    protected $module;
    public function __construct()
    {
        $this->module = new Visit_Schedule_module();
    }

    public function update(int $id, array $data)
    {

        $visit = $this->module::findOrFail($id);
        // Update only allowed fields
        $visit->update(array_filter($data, function ($v) {
            return $v !== null;
        }));


        return [
            'status' => true,
            'message' => 'Visit schedule updated successfully',
            'data' => $visit
        ];
    }



    public function createVisit(array $data, $Visit_requirement = true)
    {
        DB::beginTransaction();
        try {
            $visit = $this->module::create([
                'user_id' => $data['user_id'],
                'reference_type' => $data['reference_type'],
                'visit_type' => $data['visit_type'],
                'reference_id' => $data['reference_id'],
                'visit_mode' => $data['visit_mode'] ?? 'visit',
                'purpose' => $data['purpose'] ?? 'Lead Visit',
                'location' => $data['location'] ?? null,
                'followup_date_from' => $data['followup_date_from'],
                'followup_date_to' => $data['followup_date_to'],
                'time' => $data['time'],
                'status' => $data['status'],
                'priority' => $data['priority'],
                'created_by' => auth()->id(),
            ]);
            $locationService = new VisitLocationService();
            $locationService->store(
                $data['user_id'],
                $data['latitude'] ?? null,
                $data['longitude'] ?? null,
                $visit->id,
                $data['visit_mode'] ?? 'visit'
            );
            if ($data['reference_type'] === 'lead') {
                $leadLogService = new LeadLogService();
                $leadLogService->createLog(
                    $data['reference_id'],
                    'visit_created',
                    $visit->id,
                    auth()->id()
                );
            }

            app(VisitNotification::class)->create($visit);

            if (!empty($data['remarks'])) {
                $this->createComment(
                    [
                        'source_type' => 'visit',
                        'parent_id' => null,
                        'comment' => $data['remarks'],
                        'user_id' => auth()->id(),
                    ],
                    $visit->id
                );
            }


            if (!empty($data['requirement']) && is_array($data['requirement'])) {
                foreach ($data['requirement'] as $req) {
                    if (
                        !isset($req['quantity']) ||
                        $req['quantity'] === '' ||
                        $req['quantity'] === null
                    ) {
                        continue;
                    }

                    $requirement = Visit_requirement::create([
                        'requirement' => 'TATA Tiscon 550SD',
                        'quantity' => $req['quantity'],
                        'quantity_type' => $req['quantity_type'],
                        'source_type' => $req['source_type'] ?? 'visit',
                        'source_id' => $Visit_requirement ? $visit->id : $req['source_id'],
                        'assign_dealer' => $data['assign_dealer'] ?? null,
                        'created_by' => auth()->id(),
                        'status' => 'pending',
                    ]);
                    $leadLogService = new LeadLogService();
                    $leadLogService->createLog(
                        $Visit_requirement ? $visit->id : $req['source_id'],
                        'requirement_added',
                        $requirement->id,
                        auth()->id()
                    );
                }
            }

            if (!empty($data['image']) && is_array($data['image'])) {
                $imageService = new VisitImageServices();
                $imageService->processVisitImages($visit->id, $data['image']);
            }

            DB::commit();

            return [
                'status' => 'success',
                'message' => 'Visit successfully added.',
                'visit_id' => $visit->id
            ];
        } catch (\Exception $e) {
            dd($e);
            DB::rollBack();
            throw $e;
        }
    }

    public function createComment(array $data, $sourceId)
    {
        DB::beginTransaction();

        try {
            $isCallingDepartment = $this->isCallingDepartmentUser();
            $sourceType = $data['source_type'];

            if ($isCallingDepartment && in_array($sourceType, ['lead', 'calling'])) {
                $sourceType = 'calling';
            }

            $comment = LeadComment::create([
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'parent_id' => $data['parent_id'] ?? null,
                'comment' => $data['comment'],
                'followup_date' => !empty($data['followup_date']) ? $data['followup_date'] : null,
                'followup_time' => !empty($data['followup_time']) ? $data['followup_time'] : null,
                'added_by' => auth()->id(),
            ]);

            $leadId = null;
            $visit = null;
            if (in_array($sourceType, ['lead', 'calling'])) {
                $leadId = $sourceId;
            } elseif ($sourceType === 'visit') {
                $visit = DB::table('visit_schedules')->where('id', $sourceId)->first();
                if ($visit && $visit->reference_type === 'lead') {
                    $leadId = $visit->reference_id;
                }
            }

            if (!isset($data['parent_id'])) {
                $leadLogService = new LeadLogService();

                if (in_array($sourceType, ['lead', 'calling'])) {
                    $leadLogService->createLog(
                        $sourceId,
                        ($isCallingDepartment || $sourceType === 'calling') ? 'calling_comment' : 'comment_added',
                        $comment->id,
                        auth()->id()
                    );
                } elseif ($sourceType === 'visit' && $isCallingDepartment && $leadId) {
                    $leadLogService->createLog(
                        $leadId,
                        'calling_comment',
                        $comment->id,
                        auth()->id()
                    );
                }
            }

            if ($leadId) {
                $isConverted = filter_var($data['converted'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $isRejected = filter_var($data['rejected'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($isConverted) {
                    DB::table('leads')->where('id', $leadId)->update([
                        'call_status' => 'converted',
                    ]);
                    $comment->call_status = 'converted';
                } elseif ($isRejected) {
                    DB::table('leads')->where('id', $leadId)->update([
                        'call_status' => 'rejected',
                    ]);
                    $comment->call_status = 'rejected';
                } elseif (!empty($data['call_status']) && in_array($data['call_status'], ['pending', 'converted', 'rejected'], true)) {
                    DB::table('leads')->where('id', $leadId)->update([
                        'call_status' => $data['call_status'],
                    ]);
                    $comment->call_status = $data['call_status'];
                } else {
                    $currentStatus = DB::table('leads')->where('id', $leadId)->value('call_status');
                    $comment->call_status = $currentStatus ?? 'pending';
                }
            }

            DB::commit();

            return $comment;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    private function isCallingDepartmentUser(): bool
    {
        $user = auth()->user();
        if (!$user || empty($user->role_id)) {
            return false;
        }

        return DB::table('usr_roles')
            ->where('id', $user->role_id)
            ->where('role_code', 'calling_department')
            ->exists();
    }

    public function createAgentVisit(array $data, $Visit_requirement = true)
    {
        DB::beginTransaction();
        try {
            $visit = $this->module::create([
                'user_id' => $data['user_id'],
                'reference_type' => $data['reference_type'],
                'visit_type' => $data['visit_type'],
                'reference_id' => $data['reference_id'],
                'visit_mode' => $data['visit_mode'] ?? 'visit',
                'purpose' => $data['purpose'] ?? 'Lead Visit',
                'location' => $data['location'] ?? null,
                'followup_date_from' => $data['followup_date_from'],
                'followup_date_to' => $data['followup_date_to'],
                'time' => $data['time'],
                'status' => $data['status'],
                'priority' => $data['priority'],
                'created_by' => auth()->id(),
            ]);

            if ($data['reference_type'] === 'lead') {
                $leadLogService = new LeadLogService();
                $leadLogService->createLog(
                    $data['reference_id'],
                    'visit_created',
                    $visit->id,
                    auth()->id()
                );
            }

            if (!empty($data['remarks'])) {
                $this->createComment(
                    [
                        'source_type' => 'visit',
                        'parent_id' => null,
                        'comment' => $data['remarks'],
                        'user_id' => auth()->id(),
                    ],
                    $visit->id
                );
            }


            if (!empty($data['requirement']) && is_array($data['requirement'])) {
                foreach ($data['requirement'] as $req) {
                    Visit_requirement::create([
                        'requirement' => 'TATA Tiscon 550SD',
                        'quantity' => $req['quantity'],
                        'quantity_type' => $req['quantity_type'],
                        'source_type' => $req['source_type'] ?? 'visit',
                        'source_id' => $Visit_requirement ? $visit->id : $req['source_id'],
                        'assign_dealer' => $data['assign_dealer'] ?? null,
                        'created_by' => auth()->id(),
                        'status' => 'pending',
                    ]);
                }
            }
            DB::commit();

            return [
                'status' => 'success',
                'message' => 'Visit successfully added.',
                'visit_id' => $visit->id
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    public function createVisitsAGENT(array $data, $Visit_requirement = true)
    {
        DB::beginTransaction();
        try {
            $visit = $this->module::create([
                'user_id' => $data['user_id'],
                'reference_type' => $data['reference_type'],
                'visit_type' => $data['visit_type'],
                'reference_id' => $data['reference_id'],
                'visit_mode' => $data['visit_mode'] ?? 'visit',
                'purpose' => $data['purpose'] ?? 'Lead Visit',
                'location' => $data['location'] ?? null,
                'followup_date_from' => $data['followup_date_from'],
                'followup_date_to' => $data['followup_date_to'],
                'time' => $data['time'],
                'status' => $data['status'],
                'priority' => $data['priority'],
                'created_by' => auth()->id(),
            ]);

            if ($data['reference_type'] === 'lead') {
                $leadLogService = new LeadLogService();
                $leadLogService->createLog(
                    $data['reference_id'],
                    'visit_created',
                    $visit->id,
                    auth()->id()
                );
            }

            if (!empty($data['remarks'])) {
                $this->createComment(
                    [
                        'source_type' => 'visit',
                        'parent_id' => null,
                        'comment' => $data['remarks'],
                        'user_id' => auth()->id(),
                    ],
                    $visit->id
                );
            }


            if (!empty($data['requirement']) && is_array($data['requirement'])) {
                foreach ($data['requirement'] as $req) {
                    Visit_requirement::create([
                        'requirement' => 'TATA Tiscon 550SD',
                        'quantity' => $req['quantity'],
                        'quantity_type' => $req['quantity_type'],
                        'source_type' => $req['source_type'] ?? 'visit',
                        'source_id' => $Visit_requirement ? $visit->id : $req['source_id'],
                        'assign_dealer' => $data['assign_dealer'] ?? null,
                        'created_by' => auth()->id(),
                        'status' => 'pending',
                    ]);
                }
            }
            DB::commit();

            return [
                'status' => 'success',
                'message' => 'Visit successfully added.',
                'visit_id' => $visit->id
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function getPagination()
    {
        $limit = request()->get('limit', 10);
        $page = request()->get('page', 1);
        $offset = ($page - 1) * $limit;

        return compact('limit', 'page', 'offset');
    }

    public function fetchVisits($referenceType, $referenceId, $limit, $offset)
    {
        $baseQuery = DB::table('visit_schedules as vs')
            ->where('vs.reference_type', $referenceType)
            ->where('vs.reference_id', $referenceId);
        $total = (clone $baseQuery)->count();
        $records = (clone $baseQuery)
            ->leftJoin('users as u', 'u.id', '=', 'vs.user_id')
            ->leftJoin('visit_schedules_status as visit_status', 'vs.status', '=', 'visit_status.id')

            ->leftJoin('leads as l', function ($join) {
                $join->on('l.id', '=', 'vs.reference_id')
                    ->where('vs.reference_type', 'lead');
            })
            ->leftJoin('companies as c', function ($join) {
                $join->on('c.id', '=', 'vs.reference_id')
                    ->where('vs.reference_type', 'company');
            })
            ->select(
                'vs.*',
                'u.user_name as assigned_person_name',
                'u.email as assigned_person_email',
                'visit_status.status_name as visit_status',
                DB::raw("
                    CASE
                        WHEN vs.reference_type = 'company' THEN c.owner_name
                        WHEN vs.reference_type = 'lead' THEN l.customer_name
                        ELSE NULL
                    END as customer_name
                "),
                DB::raw('(
                    SELECT COUNT(*)
                    FROM requirement_bucket rb
                    WHERE rb.source_type = "visit"
                      AND rb.source_id = vs.id
                ) as total_requirement')
            )
            ->orderBy('vs.created_at', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get();
        return compact('records', 'total');
    }

    public function fetchRequirements($referenceType, $referenceId, $limit = 10, $offset = 0)
    {
        $baseQuery = DB::table('requirement_bucket as rb')
            ->leftJoin('users as u', 'u.id', '=', 'rb.created_by')
            ->leftJoin('visit_schedules as vs', 'vs.id', '=', 'rb.source_id')
            ->where(function ($q) use ($referenceType, $referenceId) {

                // Direct (lead / company / deal)
                $q->where(function ($q1) use ($referenceType, $referenceId) {
                    $q1->where('rb.source_type', $referenceType)
                        ->where('rb.source_id', $referenceId);
                })

                    // Visit based
                    ->orWhere(function ($q2) use ($referenceType, $referenceId) {
                        $q2->where('rb.source_type', 'visit')
                            ->where('vs.reference_type', $referenceType)
                            ->where('vs.reference_id', $referenceId);
                    });
            });

        $total = (clone $baseQuery)->count();

        $records = (clone $baseQuery)
            ->select(
                'rb.*',
                'u.user_name as created_by_name',
                'u.email as created_by_email'
            )
            ->orderBy('rb.created_at', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get();

        return compact('records', 'total');
    }

    public function fetchActivities($leadId, $visitIds = [], $requirementIds = [], $limit, $offset)
    {
        $baseQuery = DB::table('history_buckets')
            ->where(function ($query) use ($leadId, $visitIds, $requirementIds) {

                $query->where(function ($q) use ($leadId) {
                    $q->where('reference_to', 'leads')
                        ->where('reference_id', $leadId);
                });

                if (!empty($visitIds)) {
                    $query->orWhere(function ($q) use ($visitIds) {
                        $q->where('reference_to', 'visit_schedule')
                            ->whereIn('reference_id', $visitIds);
                    });
                }

                if (!empty($requirementIds)) {
                    $query->orWhere(function ($q) use ($requirementIds) {
                        $q->where('reference_to', 'requirement_bucket')
                            ->whereIn('reference_id', $requirementIds);
                    });
                }
            });

        $total = (clone $baseQuery)->count();

        $records = (clone $baseQuery)
            ->orderBy('created_at', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get();

        return compact('records', 'total');
    }
}
