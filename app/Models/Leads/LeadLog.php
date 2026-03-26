<?php

namespace App\Models\Leads;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeadLog extends Model
{
    use HasFactory;

    protected $table = 'lead_logs';

    protected $fillable = [
        'lead_id',
        'type',
        'reference_id',
        'user_id',
        'description'
    ];

    public $timestamps = true;


    /* ================= RELATIONS ================= */

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
