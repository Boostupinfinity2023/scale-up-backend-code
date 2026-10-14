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
            $userId = auth()->id() ?? $request->user_id;
            $capturedAt = $request->filled('created_at')
                ? Carbon::parse($request->input('created_at'))->timezone(config('app.timezone'))
                : now();
            $capturedAtValue = $capturedAt->format('Y-m-d H:i:s');

            $onDuty = DB::table('attendance_sheet')
                ->where('usr_id', $userId)
                ->where('clockIn', '<=', $capturedAtValue)
                ->where(function ($query) use ($capturedAtValue) {
                    $query->whereNull('clockOut')
                        ->orWhere('clockOut', '>=', $capturedAtValue);
                })
                ->exists();

            if (!$onDuty) {
                return response()->json([
                    'message' => 'Location ignored. User is not clocked in.',
                    'ignored' => true,
                ], 200);
            }

            UserLocation::create([
                'user_id' => $userId,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'created_at' => $capturedAtValue,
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

            $locations = $this->pointsDuringAttendance($locations, $user_id, $date);

            $leadIds = $locations
                ->filter(fn ($loc) => strtolower((string) $loc->relation_type) === 'lead' && !empty($loc->relation_id))
                ->pluck('relation_id')
                ->unique()
                ->values();

            $visitIds = $locations
                ->filter(fn ($loc) => strtolower((string) $loc->relation_type) !== 'lead' && !empty($loc->relation_id))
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

            $visits = $this->visitDetails($visitIds->all())->keyBy('id');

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
                } else {
                    $visit = $visits->get($loc->relation_id);
                    $loc->relation_data = $visit ? $this->visitRelationData($visit) : null;
                    if ($visit && $type === '') {
                        $loc->relation_type = $visit->visit_mode ?: 'visit';
                    }
                }

                return $loc;
            });

            $totalKm = $this->travelDistanceKm($locations->values());

            $extraVisits = $this->visitDetailsForDay($user_id, $date, $visitIds->all());
            foreach ($extraVisits as $visit) {
                $locations->push((object) [
                    'id' => 'visit-' . $visit->id,
                    'latitude' => null,
                    'longitude' => null,
                    'created_at' => $visit->created_at ?: $visit->followup_date_from,
                    'relation_id' => $visit->id,
                    'relation_type' => $visit->visit_mode ?: 'visit',
                    'relation_data' => $this->visitRelationData($visit),
                ]);
            }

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

    private function visitDetails(array $visitIds)
    {
        if (empty($visitIds)) {
            return collect();
        }

        return $this->visitDetailsQuery()->whereIn('vs.id', $visitIds)->get();
    }

    private function visitDetailsForDay($userId, string $date, array $excludeIds)
    {
        $query = $this->visitDetailsQuery()
            ->where('vs.user_id', $userId)
            ->where(function ($q) use ($date) {
                $q->whereDate('vs.created_at', $date)
                    ->orWhereDate('vs.followup_date_from', $date);
            });

        if (!empty($excludeIds)) {
            $query->whereNotIn('vs.id', $excludeIds);
        }

        return $query->orderBy('vs.created_at')->get();
    }

    private function visitDetailsQuery()
    {
        return DB::table('visit_schedules as vs')
            ->leftJoin('leads as l', function ($join) {
                $join->on('l.id', '=', 'vs.reference_id')
                    ->whereRaw('LOWER(vs.reference_type) = ?', ['lead']);
            })
            ->leftJoin('companies as c', function ($join) {
                $join->on('c.id', '=', 'vs.reference_id')
                    ->whereRaw('LOWER(vs.reference_type) IN (?, ?, ?)', ['dealer', 'mason', 'architect']);
            })
            ->select(
                'vs.id',
                'vs.reference_type',
                'vs.reference_id',
                'vs.purpose',
                'vs.location',
                'vs.visit_mode',
                'vs.created_at',
                'vs.followup_date_from',
                DB::raw("
                    CASE
                        WHEN LOWER(vs.reference_type) = 'lead' THEN l.email
                        ELSE c.email
                    END as email
                "),
                DB::raw("
                    CASE
                        WHEN LOWER(vs.reference_type) = 'lead' THEN l.customer_name
                        ELSE c.owner_name
                    END as customer_name
                ")
            );
    }

    private function visitRelationData(object $visit): array
    {
        return [
            'id' => $visit->id,
            'email' => $visit->email,
            'customer_name' => $visit->customer_name,
            'reference_type' => $visit->reference_type,
            'purpose' => $visit->purpose,
            'location' => $visit->location,
        ];
    }

    /**
     * Keep GPS captured while this user was clocked in on the selected day.
     */
    private function pointsDuringAttendance($locations, $userId, string $date)
    {
        $dayStart = $date . ' 00:00:00';
        $dayEnd = $date . ' 23:59:59';

        $shifts = DB::table('attendance_sheet')
            ->where('usr_id', $userId)
            ->where('clockIn', '<=', $dayEnd)
            ->where(function ($query) use ($dayStart) {
                $query->whereNull('clockOut')
                    ->orWhere('clockOut', '>=', $dayStart);
            })
            ->get(['clockIn', 'clockOut']);

        if ($shifts->isEmpty()) {
            return $locations->filter(fn () => false)->values();
        }

        return $locations->filter(function ($point) use ($shifts) {
            $capturedAt = Carbon::parse($point->created_at);

            foreach ($shifts as $shift) {
                $start = Carbon::parse($shift->clockIn);
                $end = $shift->clockOut ? Carbon::parse($shift->clockOut) : now();
                if ($capturedAt->betweenIncluded($start, $end)) {
                    return true;
                }
            }

            return false;
        })->values();
    }

    /**
     * Sum movement, not GPS noise. Short wobble and impossible jumps are skipped
     * so two phones on the same drive stay close to the same distance.
     */
    private function travelDistanceKm($points): float
    {
        $minMeters = 50;
        $maxSpeedKmh = 130;
        $totalMeters = 0.0;
        $previous = null;

        foreach ($points as $point) {
            $lat = (float) $point->latitude;
            $lng = (float) $point->longitude;
            if (!is_finite($lat) || !is_finite($lng) || ($lat == 0.0 && $lng == 0.0)) {
                continue;
            }

            $capturedAt = Carbon::parse($point->created_at);
            if ($previous === null) {
                $previous = ['lat' => $lat, 'lng' => $lng, 'at' => $capturedAt];
                continue;
            }

            $meters = $this->haversineDistanceKm($previous['lat'], $previous['lng'], $lat, $lng) * 1000;
            $seconds = $capturedAt->getTimestamp() - $previous['at']->getTimestamp();

            if ($meters < $minMeters) {
                continue;
            }

            $speedKmh = $seconds > 0 ? ($meters / 1000) / ($seconds / 3600) : INF;
            if ($speedKmh > $maxSpeedKmh) {
                continue;
            }

            $totalMeters += $meters;
            $previous = ['lat' => $lat, 'lng' => $lng, 'at' => $capturedAt];
        }

        return round($totalMeters / 1000, 2);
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
