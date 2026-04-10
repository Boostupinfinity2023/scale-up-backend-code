<?php

namespace App\Services\Workplan;

use App\Models\Workplan;
use App\Models\WorkplanChangeRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WorkplanChangeRequestService
{
    public function __construct(private Workplancache $cache)
    {
    }

    // ─── Store ────────────────────────────────────────────────────────────────
    public function store($request, int $workPlanId)
    {
        $plan = Workplan::findOrFail($workPlanId);
        if ($plan->user_id !== Auth::id()) {
            abort(403, 'You are not allowed to request changes for this plan.');
        }

        $alreadyPending = WorkplanChangeRequest::where('work_plan_id', $workPlanId)
            ->where('status', 'pending')
            ->exists();

        if ($alreadyPending) {
            abort(422, 'A pending change request already exists for this plan. Wait for it to be resolved before submitting another.');
        }

        $validated = $request->validated();
        $newDate = $validated['new_date'] ?? $plan->date;

        if (
            $validated['new_state'] === $plan->state &&
            $validated['new_city'] === $plan->city &&
            $newDate === $plan->date
        ) {
            abort(422, 'No changes detected. Please modify at least one field.');
        }

        $changeRequest = WorkplanChangeRequest::create([
            'work_plan_id' => $plan->id,
            'user_id' => $plan->user_id,
            'old_state' => $plan->state,
            'old_city' => $plan->city,
            'old_date' => $plan->date,
            'new_state' => $validated['new_state'],
            'new_city' => $validated['new_city'],
            'new_date' => $newDate,
            'reason' => $validated['reason'] ?? null,
            'status' => 'pending',
        ]);

        $this->cache->flushPrefix("workplan_agent_{$plan->user_id}");

        return [
            'data' => $changeRequest,
            'message' => 'Change request submitted successfully.',
            'status' => 200,
        ];
    }

    public function appstore($data, int $workPlanId)
    {
        $plan = Workplan::findOrFail($workPlanId);

        if ($plan->user_id !== Auth::id()) {
            abort(403, 'You are not allowed to request changes for this plan.');
        }

        $alreadyPending = WorkplanChangeRequest::where('work_plan_id', $workPlanId)
            ->where('status', 'pending')
            ->exists();

        if ($alreadyPending) {
            abort(422, 'A pending change request already exists for this plan.');
        }

        //  data already validated
        $changeRequest = WorkplanChangeRequest::create([
            'work_plan_id' => $workPlanId,
            'user_id' => Auth::id(),

            'old_state' => $plan->state,
            'old_city' => $plan->city,
            'old_date' => $plan->date ?? null,
            
            'new_state' => $data['new_state'],
            'new_city' => $data['new_city'],
            'new_date' => $data['new_date'] ?? null,
            'reason' => $data['reason'] ?? null,
            'status' => 'pending',
        ]);

        return [
            'message' => 'Change request submitted successfully.',
            'data' => $changeRequest
        ];
    }

    // ─── Resolve (approve / reject) ───────────────────────────────────────────
    public function resolve(int $id, string $action): WorkplanChangeRequest
    {
        $changeRequest = WorkplanChangeRequest::findOrFail($id);

        if ($changeRequest->status !== 'pending') {
            abort(422, "This request has already been {$changeRequest->status}.");
        }

        DB::transaction(function () use ($changeRequest, $action) {
            $changeRequest->update([
                'status' => $action,
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            if ($action === 'approved') {
                $affected = Workplan::where('id', $changeRequest->work_plan_id)
                    ->update([
                        'state' => $changeRequest->new_state,
                        'city' => $changeRequest->new_city,
                        'date' => $changeRequest->new_date ?? $changeRequest->old_date,
                    ]);

                if ($affected === 0) {
                    throw new \RuntimeException(
                        "Workplan #{$changeRequest->work_plan_id} no longer exists."
                    );
                }

                $this->cache->flush();
            }
        });

        return $changeRequest->fresh();
    }
}
