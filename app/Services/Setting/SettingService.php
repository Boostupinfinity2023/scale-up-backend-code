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
            $userId = auth()->id() ?? 1;
            
            if (!isset($data['rates']) || !is_array($data['rates'])) {
                throw new \Exception("Rates data is missing or invalid.");
            }
            
            $createdRecords = [];
            foreach ($data['rates'] as $rate) {
                $recordData = [
                    'entries_type' => 'km',
                    'amount' => $rate['chargePerKm'],
                    'state' => $rate['state'],
                    'role_id' => $rate['role_id'],
                    'create_by' => $userId,
                ];
                if (isset($rate['description'])) {
                    $recordData['description'] = $rate['description'];
                }
                
                $createdRecords[] = $this->module->create($recordData);
            }

            return [
                "success" => true,
                "message" => "Rates added successfully.",
                "details" => $createdRecords
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }
    
    public function setKmupdate($data = [])
    {
        try {
            if (!isset($data['rates']) || !is_array($data['rates'])) {
                throw new \Exception("Rates data is missing or invalid.");
            }
            
            $userId = auth()->id() ?? 1;
            $updatedRecords = [];
            
            foreach ($data['rates'] as $rate) {
                $updateData = [
                    'amount' => $rate['chargePerKm'],
                    'create_by' => $userId,
                ];
                if (isset($rate['description'])) {
                    $updateData['description'] = $rate['description'];
                }
                
                $record = $this->module->updateOrCreate(
                    [
                        'entries_type' => 'km',
                        'state' => $rate['state'],
                        'role_id' => $rate['role_id'],
                    ],
                    $updateData
                );
                
                $updatedRecords[] = $record;
            }
            
            return [
                "success" => true,
                'data'   => $updatedRecords,
                "message" => "Rates updated successfully."
            ];
    
        } catch (\Exception $e) {
            throw $e;
        }
    }
    
    public function getchargePerKm()
    {
        $records = $this->module->where('entries_type','km')->get();
        return [
            "success" => true,
            'data'   => $records,
            "message" => "Rates fetched successfully."
        ];
    }

}
