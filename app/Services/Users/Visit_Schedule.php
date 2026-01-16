<?php

namespace App\Services\Users;
use App\Models\Users\Visit_Schedule as Visit_Schedule_module;
use App\Models\Users\Visit_requirement;
use App\Models\Users\Assigned_shift;
use Carbon\Carbon;
use App\Services\Notification as Notify;
use Illuminate\Support\Facades\DB;
class Visit_Schedule
{
    protected  $module;
    public function __construct()
    {
        $this->module = new Visit_Schedule_module();
    }

    public function update($visit_id, array $data = [])
    {
        DB::beginTransaction();
    
        try {
            $record = $this->module->findOrFail($visit_id);
            $oldData = $record->toArray();
    
            $visitFields = collect($data)->except(['requirement'])->toArray();
    
            $changes = [];
            foreach ($visitFields as $key => $newValue) {
                if (array_key_exists($key, $oldData) && $oldData[$key] != $newValue) {
                    $changes[$key] = [
                        'old' => $oldData[$key],
                        'new' => $newValue
                    ];
                }
            }
    
            if (!empty($visitFields)) {
                $record->update($visitFields);
            }
    
            if (!empty($changes)) {
                $message = "Updated visit schedule: " . collect($changes)->map(
                    fn ($v, $k) => ucfirst($k) . " ({$v['old']} → {$v['new']})"
                )->implode(', ');
    
                (new \App\Services\History)->store([
                    'explain_text' => $message,
                    'reference_to' => "visit_schedule|{$visit_id}"
                ]);
            }
    
            if (array_key_exists('requirement', $data)) {
                foreach ($data['requirement'] as $req) {
                   $reqChanges = (new \App\Services\Users\Visit_requirement())->update($req['id'] ?? null, $req);
                }
            }
    
            DB::commit();
    
            return [
                'status' => 'success',
                'message' => 'Record updated successfully.',
                'changed_fields' => $changes ?? []
            ];
    
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    
    
    public function createVisit(array $data){
        DB::beginTransaction();

        try {
            $visit = $this->module::create([
                'user_id'             => $data['user_id'],
                'reference_type'      => $data['reference_type'],
                'reference_id'        => $data['reference_id'],
                'visit_mode'          => $data['visit_mode'],
                'purpose'             => $data['purpose'],
                'location'            => $data['location'] ?? null,
                'followup_date_from'  => $data['followup_date_from'],
                'followup_date_to'    => $data['followup_date_to'],
                'time'                => $data['time'],
                'status'              => $data['status'],
                'priority'            => $data['priority'],
                'created_by'          => auth()->id(),
            ]);

            if (!empty($data['requirement']) && is_array($data['requirement'])) {
                foreach ($data['requirement'] as $req) {
                    Visit_requirement::create([
                        'requirement'   => $req['requirement'],
                        'quantity'      => $req['quantity'],
                        'quantity_type' => $req['quantity_type'],
                        'source_type'   => $req['source_type'],
                        'source_id'     => $visit->id,
                        'created_by'    => auth()->id(),
                        'status'        => 'open',
                    ]);
                }
            }
            DB::commit();

            return [
                'status'  => 'success',
                'message' => 'Visit successfully added.',
                'visit_id'=> $visit->id
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
        
    }
    
    
}