<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Notification extends Model
{
    protected $table = 'notifications';

    protected $primaryKey = 'id';

    protected $fillable = [
        'usr_id',
        'notifiable_type',
        'notifiable_id',
        'title',
        'message',
        'priority',
        'is_read',
        'read_at'
    ];

    protected $casts = [
        'usr_id'         => 'integer',
        'priority'       => 'string',
        'is_read'        => 'boolean',
        'notifiable_id'  => 'integer',
        'read_at'        => 'datetime',
        'created_at'     => 'datetime',
        'updated_at'     => 'datetime',
    ];
}
