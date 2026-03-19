<?php

namespace App\Models\Leads;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeadComment extends Model
{
    protected $fillable = [
        'source_type',
        'source_id',
        'parent_id',
        'comment',
        'added_by'
    ];

    public function replies()
    {
        return $this->hasMany(LeadComment::class, 'parent_id');
    }
}
