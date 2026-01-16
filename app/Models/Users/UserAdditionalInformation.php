<?php
namespace App\Models\Users;

use Illuminate\Database\Eloquent\Model;

class UserAdditionalInformation extends Model
{
    protected $table = 'usr_additional_information';
    
    protected $fillable = [
        'usr_id',
        'adhar_card_number',
        'pan_card_number',
        'account_number',
        'driving_license_number',
        'created_at',
        'updated_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'usr_id');
    }
}