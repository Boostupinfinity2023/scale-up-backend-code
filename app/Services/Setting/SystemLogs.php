<?php

namespace App\Services\Setting;

use App\Repositories\Users\UserRepository;
use App\Models\Setting\SystemLogs as systemLogsModules;
use Carbon\Carbon;
use App\Services\Notification as Notify;
use Illuminate\Support\Facades\DB;
class SystemLogs
{
    protected  $module;
    public function __construct()
    {
        $this->module =  new systemLogsModules();
    }
    
    public function getLogs()
    {
        try {
            $historyBucket = (new \App\Services\Global_Service\table())->getTableData([
                'table' => 'history_buckets',
                'select' => [ "history_buckets.id"  , "history_buckets.explain_text" , "history_buckets.created_at" , "history_buckets.updated_at" ,  DB::raw("CASE WHEN users.user_name IS NOT NULL THEN users.user_name ELSE 'system' END AS user_name")],
                'joins' => [
                    [
                        'type' => 'left',
                        'table' => 'users',
                        'on' => ['history_buckets.created_by', '=', 'users.id']
                    ]
                ],
            ]);
            return [
                'status' => 'success',
                'message' => 'History Logs record fetch successfully.',
                'data' => $historyBucket['data'] ?? [],
                'meta' => $historyBucket['meta'] ?? []
            ];
        } catch (Exception $e) {
           throw $e;
        }
    }
    
}
