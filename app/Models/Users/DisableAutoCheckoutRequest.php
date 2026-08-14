<?php

namespace App\Models\Users;

use App\Enums\DisableAutoCheckoutStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisableAutoCheckoutRequest extends Model
{
    protected $table = 'disable_auto_checkout_requests';

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'attendance_id',
        'request_date',
        'requested_at',
        'reason',
        'status',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => DisableAutoCheckoutStatus::class,
            'request_date' => 'date:Y-m-d',
            'requested_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class, 'attendance_id');
    }
}
