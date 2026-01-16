<?php
namespace App\Models\Users;

use Illuminate\Database\Eloquent\Model;
use App\Models\Users\User;

class UserDocumentBucket extends Model
{
    protected $table = 'usr_document_bucket';
    
    protected $fillable = [
        'usr_id',
        'adharcard', 
        'pancard', 
        'bank_passbook',
        'driving_license',
    ];

    public $timestamps = false;
    public function user()
    {
        return $this->belongsTo(User::class, 'usr_id', 'id'); 
    }
}
