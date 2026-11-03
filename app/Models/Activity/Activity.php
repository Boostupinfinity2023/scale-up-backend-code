<?php

namespace App\Models\Activity;

use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $fillable = [
        'activity_type',
        'customer_name',
        'phone_number',
        'email',
        'address',
        'city',
        'state',
        'pincode',
        'is_social_shared',
        'social_link',
        'meeting_date',
        'meeting_title',
        'meeting_type',
        'description',
        'cost',
        'billing_amount',
        'bill_paid_by',
        'bill_paid_by_id',
        'payment_status',
        'gifts_used',
        'gift_quantity',
        'image',
        'created_by',
        'customer_role',
        'district',
    ];

    /* ================= RELATIONS ================= */

    public function attendees()
    {
        return $this->hasMany(ActivityAttendee::class);
    }

    public function dealers()
    {
        return $this->hasMany(ActivityDealer::class);
    }
}
