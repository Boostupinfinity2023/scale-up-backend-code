<?php

namespace App\Models\Announcement;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Announcement extends Model
{
    protected $fillable = [
        'title',
        'type',
        'message',
        'file_path',
        'file_name',
        'file_type',
        'created_by',
        'is_active',
        'start_at',
        'end_at',
    ];

    // Relationship to creator
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
