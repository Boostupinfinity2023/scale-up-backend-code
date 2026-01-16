<?php
namespace App\Models\Users;

use Illuminate\Database\Eloquent\Model;
use App\Models\Users\User;
use App\Models\Company;

class UserAssignedCompany extends Model
{
    protected $table = 'usr_assigned_company';

    protected $fillable = [
        'cmp_id',
        'usr_id',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\Users\User::class, 'usr_id', 'id');  
    }


    public function company()
    {
        return $this->belongsTo(Company::class, 'cmp_id');
    }
}
