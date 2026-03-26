<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkplanChangeRequest extends Model
{
    use HasFactory;

    protected $table = 'usr_work_plan_change_requests';

    protected $fillable = [
        'work_plan_id',
        'user_id',
        'old_state',
        'old_city',
        'old_date',
        'new_state',
        'new_city',
        'new_date',
        'reason',
        'status',
        'approved_by',
        'approved_at',
    ];
}
