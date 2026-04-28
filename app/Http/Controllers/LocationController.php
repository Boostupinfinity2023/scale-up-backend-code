<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UserLocation;
use App\Services\Users\UserService;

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

    public function dayEndTravelTracking($user_id, Request $request)
    {
        $request->validate([
            'date' => 'required|date',
        ]);

        try {
            $date = $request->query('date');

            $locations = UserLocation::where('user_id', $user_id)
                ->whereDate('created_at', $date)
                ->orderBy('created_at')
                ->get(['id', 'latitude', 'longitude', 'created_at', 'relation_id', 'relation_type']);

            if ($locations->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'No travel data found for selected date.',
                    'data' => [
                        'date' => $date,
                        'total_km' => 0,
                        'points' => [],
                        'total_points' => 0,
                    ],
                ], 200);
            }
           $visitService = app(UserService::class);

            $locations = $locations->map(function ($loc) use ($visitService) {

                if (!empty($loc->relation_id)) {

                    try {
                        $visitData = $visitService->visit_location_information($loc->relation_id);

                        $loc->relation_data = $visitData['data'] ?? null;

                    } catch (\Exception $e) {
                        \Log::error($e);
                        $loc->relation_data = null;
                    }

                } else {
                    $loc->relation_data = null;
                }

                return $loc;
            });

            $totalKm = 0.0;
            for ($i = 1; $i < $locations->count(); $i++) {
                $prev = $locations[$i - 1];
                $curr = $locations[$i];
                $totalKm += $this->haversineDistanceKm(
                    (float) $prev->latitude,
                    (float) $prev->longitude,
                    (float) $curr->latitude,
                    (float) $curr->longitude
                );
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'date' => $date,
                    'total_km' => round($totalKm, 2),
                    'total_points' => $locations->count(),
                    'points' => $locations,
                ],
            ], 200);
        } catch (\Exception $e) {
            \Log::error($e);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch travel tracking data.',
                'errors' => [$e->getMessage()],
            ], 500);
        }
    }

    private function haversineDistanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }


}
