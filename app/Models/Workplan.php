<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Workplan extends Model
{
    use HasFactory;

    protected $table = 'usr_work_plans';

    protected $fillable = [
        'user_id',
        'state',
        'city',
        'date',
        'created_by',
    ];

    public function agent()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function changeRequests()
    {
        return $this->hasMany(WorkPlanChangeRequest::class, 'work_plan_id');
    }
}
