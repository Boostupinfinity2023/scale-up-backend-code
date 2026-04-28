<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserLocation extends Model
{
    protected $table = 'user_locations';

    public $timestamps = false; // since we only have created_at

    protected $fillable = [
        'user_id',
        'relation_id',     
        'relation_type',   
        'latitude',
        'longitude',
        'created_at',
    ];
}
