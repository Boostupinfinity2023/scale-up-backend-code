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
        "date",
        "time",
        "deal_quantity",
        "deal_unit",
        "expected_date",
        "remarks",
        "created_by",
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
