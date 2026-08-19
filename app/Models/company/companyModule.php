<?php

namespace App\Models\company;

use Illuminate\Database\Eloquent\Model;

class companyModule extends Model
{
    protected $table = 'companies';
    protected $fillable = [
        'owner_name',
        'company_type',
        'email',
        'phone',
        'alternate_phone',
        'address',
        'gst_number',
        'city',
        'state',
        'pincode',
        'ip_address',
        'dob',
        'status'
    ];
    public $timestamps = false;
}
