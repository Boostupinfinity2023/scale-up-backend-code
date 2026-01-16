<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Model;

class SystemLogs extends Model
{
    protected $table = 'history_buckets';

    protected $primaryKey = 'id';

    protected $fillable = [
        'explain_text',
        'created_by',
        'reference_to',
    ];
}