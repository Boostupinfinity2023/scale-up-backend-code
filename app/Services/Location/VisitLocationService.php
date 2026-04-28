<?php

namespace App\Services\Location;

use App\Models\UserLocation;

class VisitLocationService
{
    public function store(
        $userId,
        $latitude,
        $longitude,
        $relationId = null,
        $relationType = null
    ) {
        if (!$latitude || !$longitude) return;

        UserLocation::create([
            'user_id'       => $userId,
            'relation_id'   => $relationId,     //  NEW
            'relation_type' => $relationType,   //  NEW
            'latitude'      => $latitude,
            'longitude'     => $longitude,
            'created_at'    => now(),
        ]);
    }
}