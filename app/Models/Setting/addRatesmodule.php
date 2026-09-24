<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Model;

class addRatesmodule extends Model
{
    protected $table = 'set_rates';

    protected $primaryKey = 'id';

    protected $fillable = [
        'entries_type',
        'amount',
        'create_by',
        'state',
        'role_id',
    ];

    protected $casts = [
        'entries_type' => 'string',
        'amount' => 'float',
        'create_by' => 'integer',
        'role_id' => 'integer',
    ];
}