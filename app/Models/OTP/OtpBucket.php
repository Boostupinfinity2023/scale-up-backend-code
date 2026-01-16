<?php

namespace App\Models\OTP;

use Illuminate\Database\Eloquent\Model;

class OtpBucket extends Model
{
    protected $table = 'otp_bucket';

    protected $fillable = [
        'user_id',
        'otp',
        'token',
        'expiretime',
        'create_at',
        'is_used',
        'ip',
        'otp_for',
    ];

    public $timestamps = false;
}
