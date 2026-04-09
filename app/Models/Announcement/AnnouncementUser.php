<?php

namespace App\Models\Announcement;

use Illuminate\Database\Eloquent\Model;

class AnnouncementUser extends Model
{
    protected $table = 'announcement_user';

    protected $fillable = [
        'announcement_id',
        'user_id',
    ];

    public $timestamps = false;
}
