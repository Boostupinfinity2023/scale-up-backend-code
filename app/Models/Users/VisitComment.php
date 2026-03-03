<?php

namespace App\Models\Users;

use Illuminate\Database\Eloquent\Model;   // ✅ IMPORTANT
use Illuminate\Database\Eloquent\Factories\HasFactory;

class VisitComment extends Model
{
    use HasFactory;

    protected $table = 'visit_comment';

    protected $fillable = [
        'visit_id',
        'commented_by',
        'comment',
    ];
    
    
}
