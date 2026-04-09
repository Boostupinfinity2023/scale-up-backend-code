<?php

namespace App\Models\Notifications;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'usr_id',
        'type_id',
        'notifiable_type',
        'notifiable_id',
        'title',
        'message',
        'priority',
        'is_read',
        'read_at',
    ];

    // Relationship
    public function type()
    {
        return $this->belongsTo(NotificationType::class, 'type_id');
    }
}
