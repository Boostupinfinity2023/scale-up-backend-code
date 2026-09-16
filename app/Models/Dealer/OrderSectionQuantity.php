<?php

namespace App\Models\Dealer;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderSectionQuantity extends Model
{
    use HasFactory;

    protected $table = 'order_section_quantities';

    protected $fillable = [
        'order_id',
        'section',
        'quantity',
        'unit',
    ];

    public function order()
    {
        return $this->belongsTo(DealerOrder::class, 'order_id');
    }
}
