<?php

namespace App\Models\Users;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Attendance extends Model
{
    protected $table = 'attendance_sheet';
    protected $fillable = [
        'usr_id',
        'clockIn',
        'work_mode',
        'clockIn_latitude',
        'clockIn_longitude',
        'clockOut',
        'clockIn_address',
        'clockOut_address',
        'clockOut_latitude',
        'clockOut_longitude'
    ];

    public $timestamps = false;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usr_id');
    }

    public function disableAutoCheckoutRequest(): HasOne
    {
        return $this->hasOne(DisableAutoCheckoutRequest::class, 'attendance_id');
    }
}