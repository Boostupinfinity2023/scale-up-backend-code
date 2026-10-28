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
        'pin_code',
        'state',
        'district',
        'taluka',
        'interaction_type',
        'stage_of_construction',
        'estimated_construction_area',
        'cement_brand',
        'client_interest',
        'lead_status',
        'call_status',
        'deal_quantity',
        'deal_unit',
        'agent_id',
        'assign_dealer',
        'lead_source_type',
        'lead_source_id',
        'remarks',
        'expected_purchase_date',
        'consumer_finance',
        'create_by',
    ];

    protected $casts = [
        'agent_id' => 'integer',
        'lead_source_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
