<?php

namespace App\Models\Leads;

use Illuminate\Database\Eloquent\Model;

class LeadModules extends Model
{
    protected $table = 'leads';

    protected $primaryKey = 'id';

    protected $fillable = [
        'customer_name',
        'phone_number',
        'email',
        'address',
        'landmark_sector_locality',
        'region',
        'pin_code',
        'interaction_type',
        'stage_of_construction',
        'requirement',
        'quantity',
        'region_type',
        'agent_id',
        'lead_status',
        'lead_source_type',
        'lead_source_id',
    ];

    protected $casts = [
        'agent_id' => 'integer',
        'current_step' => 'integer',
        'lead_source_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}