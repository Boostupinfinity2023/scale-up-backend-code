<?php
namespace App\Services\Location;
use App\Services\SqliteServices\Sqlite;
class LocationService
{
    protected $db;

    public function __construct()
    {
        $dir = storage_path('app/location');
        if(!file_exists($dir)){
            mkdir($dir, 0777, true);
        }
        $file = $dir.'/location_buffer.db';
    
        $this->db = new Sqlite($file);
        $this->db->table("location_buffer")->createTableIfNotExists([
            "id"         => "INTEGER PRIMARY KEY AUTOINCREMENT",
            "user_id"    => "INTEGER",
            "lat"        => "REAL",
            "lng"        => "REAL",
            "created_at" => "INTEGER"
        ]);
    }

    public function store($data = [])
    {
        $lat = $data['latitude'];
        $lng = $data['longitude'];

        $this->db->table("location_buffer")->insert([
            "user_id" => auth()->id(),
            "lat" => $lat,
            "lng" => $lng,
            "created_at" => time()
        ]);

        $all = $this->db->fetch(50);
        print_r($all);
    }
}
