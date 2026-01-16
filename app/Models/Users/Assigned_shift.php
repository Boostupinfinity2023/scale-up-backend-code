<?php

namespace App\Models\Users;

use Illuminate\Database\Eloquent\Model;

class Assigned_shift extends Model
{
    protected $table = 'visit_schedules';

    protected $fillable = [
        'user_id',
        'reference_type',
        'reference_id',
        'requirement',
        'quantity',
        'priority',
        'visit_mode',
        'followup_date_from',
        'followup_date_to',
        'status',
        'created_by'
    ];

    public $timestamps = false;
}
