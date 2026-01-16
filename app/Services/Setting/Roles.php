<?php

namespace App\Services\Setting;

use Carbon\Carbon;
use App\Services\Notification as Notify;
use Illuminate\Support\Facades\DB;

use App\Models\Setting\Roles as RoleModule;
class Roles
{
    protected  $module;
    public function __construct()
    {
        $this->module =  new RoleModule();
    }

    public function store(array $data = [])
    {
        try {
            $data['add_by'] = auth()->id();
    
            if (!empty($data['role_name'])) {
                $data['role_code'] = strtolower(
                    preg_replace('/\s+/', '_', trim($data['role_name']))
                );
            }
            $record = $this->module->create($data);
            return [
                'success' => true,
                'message' => 'Role added successfully.',
                'data'    => $record,
            ];
        } catch (\Exception $e) {
            throw $e;
        }
    }

    function get()
    {
        try{
            $roles = (new \App\Services\Global_Service\table())->getTableData(
                [
                    "table" => "usr_roles",
                    "select" => ["usr_roles.*" , "users.user_name as create_person_name" , "users.email as create_person_email"],
                    "joins" => [
                        [
                            'type' => 'left',
                            'table' => 'users',
                            'on' => ['usr_roles.add_by', '=', 'users.id']
                        ]
                    ],
                ]
            );
            return [
                "status" => "success",
                "message" => "role list fetch successfully.",
                "data" => $roles["data"] ?? [],
                "meta" => $roles["meta"] ?? [],
            ];
        } catch (Exception $e) {
            throw $e; 
        }
    }
    
    public function update($role_id, array $data)
    {
        $role = $this->module->find($role_id);
        if (!$role) {
            throw new \Exception('Role not found.');
        }
        if (!empty($data['role_name'])) {
            $data['role_code'] = strtolower(
                preg_replace('/\s+/', '_', trim($data['role_name']))
            );
        }
        $role->update($data);
    
        return [
            'status'  => true,
            'message' => 'Role updated successfully.',
            'data'    => $role,
        ];
    }

}