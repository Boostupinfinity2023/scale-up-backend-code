<?php

namespace App\Models\Users;

use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    protected $table = 'users';
    protected $fillable = [
        'user_name',
        'contact_number',
        'email',
        'device_name',
        'device_id',
        'registered_device_id',
        'password',
        'role_id',
        'parent_user_id',
        'last_modification_ip',
        'country',
        'state',
        'zone',
        'city',
        'pin',
        'address',
        'status',
        'joining_date',
        'create_by'
    ];

    // Relationships
    public function additionalInformation()
    {
        return $this->hasOne(\App\Models\Users\UserAdditionalInformation::class, 'usr_id');
    }

    public function assignedCompanies()
    {
        return $this->hasMany(\App\Models\Users\UserAssignedCompany::class, 'usr_id', 'id');
    }


    public function documents()
    {
        return $this->hasMany(\App\Models\Users\UserDocumentBucket::class, 'usr_id');
    }

    public $timestamps = false;
}
