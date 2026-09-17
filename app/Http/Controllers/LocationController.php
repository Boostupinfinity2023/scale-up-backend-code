<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\UserLocation;
use Carbon\Carbon;

class LocationController extends Controller
{

    public function updateLocation(Request $request)
    {
        // Validation (better than manual if condition)
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'created_at' => 'nullable|date',
        ]);

        try {
            UserLocation::create([
                'user_id' => auth()->id() ?? $request->user_id,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'created_at' => $request->filled('created_at')
                    ? Carbon::parse($request->input('created_at'))
                        ->timezone(config('app.timezone'))
                        ->format('Y-m-d H:i:s')
                    : now(),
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

            $leadIds = $locations
                ->filter(fn ($loc) => strtolower((string) $loc->relation_type) === 'lead' && !empty($loc->relation_id))
                ->pluck('relation_id')
                ->unique()
                ->values();

            $visitIds = $locations
                ->filter(fn ($loc) => strtolower((string) $loc->relation_type) === 'visit' && !empty($loc->relation_id))
                ->pluck('relation_id')
                ->unique()
                ->values();

            $leads = $leadIds->isEmpty()
                ? collect()
                : DB::table('leads')
                    ->whereIn('id', $leadIds)
                    ->select('id', 'email', 'customer_name')
                    ->get()
                    ->keyBy('id');

            $visits = $visitIds->isEmpty()
                ? collect()
                : DB::table('visit_schedules as vs')
                    ->whereIn('vs.id', $visitIds)
                    ->leftJoin('leads as l', function ($join) {
                        $join->on('l.id', '=', 'vs.reference_id')
                            ->where('vs.reference_type', '=', 'lead');
                    })
                    ->leftJoin('companies as c', function ($join) {
                        $join->on('c.id', '=', 'vs.reference_id')
                            ->whereIn('vs.reference_type', ['Dealer', 'Mason', 'Architect']);
                    })
                    ->select(
                        'vs.id',
                        'vs.reference_type',
                        'vs.reference_id',
                        'vs.purpose',
                        'vs.location',
                        DB::raw("
                            CASE
                                WHEN vs.reference_type = 'lead' THEN l.email
                                ELSE c.email
                            END as email
                        "),
                        DB::raw("
                            CASE
                                WHEN vs.reference_type = 'lead' THEN l.customer_name
                                ELSE c.owner_name
                            END as customer_name
                        ")
                    )
                    ->get()
                    ->keyBy('id');

            $locations = $locations->map(function ($loc) use ($leads, $visits) {
                $type = strtolower((string) $loc->relation_type);

                if (empty($loc->relation_id)) {
                    $loc->relation_data = null;
                    return $loc;
                }

                if ($type === 'lead') {
                    $lead = $leads->get($loc->relation_id);
                    $loc->relation_data = $lead
                        ? [
                            'id' => $lead->id,
                            'email' => $lead->email,
                            'customer_name' => $lead->customer_name,
                            'reference_type' => 'lead',
                        ]
                        : null;
                } elseif ($type === 'visit') {
                    $loc->relation_data = $visits->get($loc->relation_id);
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
