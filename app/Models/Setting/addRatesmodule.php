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
    ];

    protected $casts = [
        'entries_type' => 'string',
        'amount' => 'integer',
        'create_by' => 'integer',
    ];
}