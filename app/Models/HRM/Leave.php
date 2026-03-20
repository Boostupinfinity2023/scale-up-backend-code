<?php

namespace App\Models\HRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Leave extends Model
{
    protected $table = 'usr_leaves';

    protected $fillable = [
        'user_id',
        'leave_type',
        'leave_duration',
        'from_date',
        'to_date',
        'remarks',
        'attachmant',
    ];
}
