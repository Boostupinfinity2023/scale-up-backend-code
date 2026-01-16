<?php

namespace App\Models\Users;
use Illuminate\Database\Eloquent\Model;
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
}