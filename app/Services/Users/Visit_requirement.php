<?php

namespace App\Services\Users;

use App\Models\Users\Visit_requirement as Visit_requirement_module;
use App\Models\Users\Assigned_shift;
use Carbon\Carbon;
use App\Services\Notification as Notify;
use Illuminate\Support\Facades\DB;

class Visit_requirement
{
    protected  $module;
    public function __construct()
    {
        $this->module = new Visit_requirement_module();
    }
    public function update($req_id, $req = [])
    {
        DB::beginTransaction();

        try {
            $changedFields = [];

            // -----------------------
            // UPDATE EXISTING
            // -----------------------
            if (!empty($req_id)) {

                $record = $this->module->find($req_id);

                if (!$record) {
                    DB::rollBack();
                    return [
                        'status' => 'not_found'
                    ];
                }

                $oldData = $record->only([
                    'requirement',
                    'quantity',
                    'quantity_type'
                ]);

                $newData = collect($req)->only([
                    'requirement',
                    'quantity',
                    'quantity_type'
                ])->toArray();

                $changes = [];

                foreach ($newData as $key => $value) {
                    if ($oldData[$key] != $value) {
                        $changes[$key] = [
                            'old' => $oldData[$key],
                            'new' => $value
                        ];
                    }
                }

                if (!empty($changes)) {
                    $record->update($newData);

                    $changedFields[] = [
                        'id' => $record->id,
                        'changes' => $changes
                    ];
                }
            }
            // -----------------------
            // INSERT NEW
            // -----------------------
            else {
                $new = $this->module->create([
                    'requirement'   => $req['requirement'],
                    'quantity'      => $req['quantity'],
                    'quantity_type' => $req['quantity_type'],
                    'source_type'   => $req['source_type'],
                    'source_id'     => $req['source_id'],
                    'created_by'    => auth()->id(),
                    'status'        => 'open',
                ]);
            }

            DB::commit();

            return [
                'status' => empty($changedFields) ? 'no_change' : 'success',
                'changed_fields' => $changedFields
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    public function create($data = [])
    {
        try {
            DB::beginTransaction();
            $requirement = $this->module::create($data);
            (new \App\Services\History)->store([
                'explain_text' => "Added new requirement #{$requirement->id}",
                'reference_to' => "requirement_bucket|{$requirement->id}",
            ]);

            DB::commit();
            return [
                'status' => 'success',
                'message' => "Requirement successfully Added.",
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function updateStatus($id, $status)
    {
        try {
            DB::beginTransaction();
            $requirement = $this->module::find($id);
            if (!$requirement) {
                DB::rollBack();
                throw new \Exception("Requirement not found.");
            }
            $requirement->update([
                'status' => $status,
            ]);
            DB::commit();
            return [
                'status' => 'success',
                'message' => "Requirement successfully updated.",
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
