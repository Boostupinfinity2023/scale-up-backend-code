<?php

namespace App\Models\Media;
use Illuminate\Database\Eloquent\Model;
class Media extends Model
{
    protected $table = 'file_buckets';
    protected $fillable = [
        'file_name',
        'size',
        'hash_id',
        'type',
        'ref_table',
        'ref_id',
        'ip_address',
        'access_type',
        'storage_type',
        'usr_id',
        'meta_data'
    ];
    public $timestamps = false;
}