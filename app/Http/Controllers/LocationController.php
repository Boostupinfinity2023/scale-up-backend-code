<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UserLocation;

class LocationController extends Controller
{
    public function updateLocation(Request $request)
    {
        // Validation (better than manual if condition)
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        try {
            UserLocation::create([
                'user_id' => $request->user_id,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'created_at' => now(),
            ]);

            return response()->json([
                'message' => 'Location saved successfully'
            ], 200);

        } catch (\Exception $e) {

            \Log::error($e);

            return response()->json([
                'message' => 'Database error'
            ], 500);
        }
    }

    public function latestLocation($user_id)
    {
        try {
            $location = UserLocation::where('user_id', $user_id)
                ->orderByDesc('created_at')
                ->first();

            if (!$location) {
                return response()->json([
                    'message' => 'No location found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $location
            ], 200);

        } catch (\Exception $e) {

            \Log::error($e);

            return response()->json([
                'message' => 'Database error'
            ], 500);
        }
    }

    public function allLatestLocations()
    {
        try {

            $subQuery = UserLocation::selectRaw('user_id, MAX(created_at) as max_time')
                ->groupBy('user_id');

            $locations = UserLocation::joinSub($subQuery, 'latest', function ($join) {
                $join->on('user_locations.user_id', '=', 'latest.user_id')
                    ->on('user_locations.created_at', '=', 'latest.max_time');
            })
                ->get();

            return response()->json($locations, 200);

        } catch (\Exception $e) {

            \Log::error($e);

            return response()->json([
                'message' => 'Database error'
            ], 500);
        }
    }


}
