<?php

namespace App\Models\Leads;

use Illuminate\Database\Eloquent\Model;

class LeadImageModules extends Model
{
    protected $table = 'lead_images';

    protected $fillable = [
        'lead_id',
        'image_path',
        'size',
        'type',
        'uploaded_by',
    ];
}
