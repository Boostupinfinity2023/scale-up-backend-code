<?php

namespace App\Models\Dealer;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DealerOrder extends Model
{
    use HasFactory;

    protected $table = "dealer_order";

    protected $fillable = [
        "dealer_id",
        "expected_date",
        "remarks",
        "delivery_status",
        "created_by",
    ];

    public function sections()
    {
        return $this->hasMany(OrderSectionQuantity::class, 'order_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
