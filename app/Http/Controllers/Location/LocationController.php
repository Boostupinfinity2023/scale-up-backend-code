<?php

namespace App\Http\Controllers\Location;

use App\Http\Requests\Location\LocationPingRequest;
use App\Services\Location\LocationService;
use App\Traits\ApiResponse;

class LocationController
{
    use ApiResponse;

    private $locationService;

    public function __construct(LocationService $locationServices)
    {
        $this->locationService = $locationServices;
    }

    public function locationPingStore(LocationPingRequest $request)
    {
        try
        {
            $this->locationService->store($request->validated());
        }catch(\Exception $e)
        {
            throw $e;
        }
    }

}