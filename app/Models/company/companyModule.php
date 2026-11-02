<?php

namespace App\Models\company;

use Illuminate\Database\Eloquent\Model;

class companyModule extends Model
{
    protected $table = 'companies';
    protected $fillable = [
        'cmp_id',
        'owner_name',
        'company_type',
        'email',
        'phone',
        'alternate_phone',
        'address',
        'gst_number',
        'city',
        'state',
        'zone',
        'pincode',
        'ip_address',
        'dob',
        'status',
        'is_prospective',
    ];

    protected $casts = [
        'is_prospective' => 'boolean',
    ];

    public $timestamps = false;
}
