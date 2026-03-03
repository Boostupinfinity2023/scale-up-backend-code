<?php
namespace App\Models\Users;

use Illuminate\Database\Eloquent\Model;
use App\Models\Users\User;
class Visit_Schedule extends Model
{
    protected $table = 'visit_schedules';

    protected $fillable = [
        'user_id',
        'reference_type',
        'visit_type',
        'reference_id',
        'visit_mode',
        'purpose',
        'location',
        'followup_date_from',
        'followup_date_to',
        'time',
        'status',
        'priority',
        'created_by',
    ];

    public $timestamps = true;
}
