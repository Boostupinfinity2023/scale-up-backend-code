<?php

namespace App\Models\Users;

use Illuminate\Database\Eloquent\Model;

class VisitScheduleImageModules extends Model
{
    protected $table = 'visit_schedule_images';

    protected $fillable = [
        'visit_schedule_id',
        'image_path',
        'size',
        'type',
        'uploaded_by',
    ];
}
