<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class History extends Model
{
    protected $table = 'history_buckets';

    protected $primaryKey = 'id';

    protected $fillable = [
        'explain_text',
        'created_by',
        'reference_to',
        'reference_id',
    ];

    protected $casts = [
        'explain_text'   => 'string',
        'created_by'     => 'integer',
        'reference_to'   => 'string',
    ];
    
    public $timestamps = false;
}