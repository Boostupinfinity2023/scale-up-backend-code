<?php

namespace App\Models\Users;

use Illuminate\Database\Eloquent\Model;
use App\Models\Users\User;

class Visit_requirement extends Model
{
    protected $table = 'requirement_bucket';

    protected $fillable = [
        'requirement',
        'quantity',
        'quantity_type',
        'source_type',
        'source_id',
        'assign_dealer',
        'created_by',
        'status',
    ];

    public $timestamps = true;
}
