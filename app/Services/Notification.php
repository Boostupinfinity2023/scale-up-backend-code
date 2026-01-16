<?php

namespace App\Services;

use App\Models\Notification as NotificationModel;

class Notification
{
    /**
     * Create Notification
     * -------------------------------------
     * Params Required:
     * usr_id            => receiver user id
     * notifiable_type   => model related type (Lead, Visit, Task etc)
     * notifiable_id     => reference id
     * title             => notification heading
     * message           => detailed message
     * priority          => low | medium | high
     */  
    public function create(array $data)
    {
        return NotificationModel::create([
            'usr_id'          => $data['usr_id'],
            'notifiable_type' => $data['notifiable_type'] ?? null, 
            'notifiable_id'   => $data['notifiable_id']   ?? null,
            'title'           => $data['title'],
            'message'         => $data['message'],
            'priority'        => $data['priority']      ?? 'medium',
            'is_read'         => 0,
            'read_at'         => null,
        ]);
    }
}
