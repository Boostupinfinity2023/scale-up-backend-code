<?php

namespace App\Services\Setting;

use App\Repositories\Users\UserRepository;
use App\Models\Setting\addRatesmodule;
use Carbon\Carbon;
use App\Services\Notification as Notify;
use Illuminate\Support\Facades\DB;
class SettingService
{
    protected  $module;
    public function __construct(UserRepository $repo)
    {
        $this->module =  new addRatesmodule();
    }

    public function store($data = [])
    {
        try {
            $data['create_by'] = auth()->user()->id;
            $record = $this->module->create($data);
            return [
                "success" => true,
                "message" => "Rate add successfully.",
                "details" => [
                    "rate_id" => $record->id,
                    "entries_type" => $record->entries_type,
                    "amount" => $record->amount,
                ]
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }
    
    public function setKmupdate($data = [])
    {
        try {
            $record = $this->module->where('entries_type','km');
            $dataReponse = $record->first();
            if (!$record) {
                throw new \Exception("Rate not found.");
            }
            $updateData = [];
            if (array_key_exists('description', $data)) {
                $updateData['description'] = $data['description'];
            }
    
            if (array_key_exists('chargePerKm', $data)) {
                $updateData['amount'] = $data['chargePerKm'];
            }
            $record->update($updateData);
            return [
                "success" => true,
                'data'   => $dataReponse,
                "message" => "Rate updated successfully."
            ];
    
        } catch (\Exception $e) {
            throw $e;
        }
    }
    
    public function getchargePerKm()
    {
        $record = $this->module->where('entries_type','km')->first();
        return [
            "success" => true,
            'data'   => $record,
            "message" => "Rate fetch successfully."
        ];
    }

}
