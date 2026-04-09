<?php

namespace App\Models\Notifications;

use Illuminate\Database\Eloquent\Model;

class NotificationType extends Model
{
    protected $table = 'notification_types';

    protected $fillable = [
        'type',
        'description',
        'icon',
        'color',
        'is_active'
    ];

    public $timestamps = false;
}
