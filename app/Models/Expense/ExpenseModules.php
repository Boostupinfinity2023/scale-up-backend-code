<?php

namespace App\Models\Expense;

use Illuminate\Database\Eloquent\Model;

class ExpenseModules extends Model
{
    protected $table = 'cmp_expense';

    protected $primaryKey = 'id';

    protected $fillable = [
        'activity_id',
        'title',
        'type',
        'date',
        'time',
        'price',
        'description',
        'status',
        'add_by',
        'last_modified_by',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'activity_id' => 'integer',
        'add_by' => 'integer',
        'last_modified_by' => 'integer',
        'lead_source_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}