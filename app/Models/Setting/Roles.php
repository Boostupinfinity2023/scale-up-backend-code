<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Model;

class Roles extends Model
{
    protected $table = 'usr_roles';

    protected $primaryKey = 'id';

    protected $fillable = [
        'role_code',
        'role_name',
        'description',
        'add_by',
    ];
    public $timestamps = false;
}
