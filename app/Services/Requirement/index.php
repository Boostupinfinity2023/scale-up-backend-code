<?php
namespace App\Services\Requirement;
use Exception;

use Illuminate\Support\Facades\DB;
class index
{
    function insert($data = [])
    {
       $data['created_by'] = auth()->id();
       $insert = DB::table("requirement_bucket")->insert($data);
       if($insert)
       {
            return [
                'status' => 'success',
                'message' => 'The requirement has been stored successfully.',
            ];
       }
       throw new \Exception("Error: requirement not store please try again.");
    }
}