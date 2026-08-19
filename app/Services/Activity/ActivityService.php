<?php

namespace App\Services\Activity;

use App\Models\Activity\Activity;
use App\Models\Expense\ExpenseModules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Services\Media\moveBucket;

class ActivityService
{
    public function create($request)
    {
        DB::beginTransaction();

        try {
            $data = $request->except(['dealers', 'attendees', 'image']);
            $image = $request->image;

            if (($data['bill_paid_by'] ?? null) !== 'dealer') {
                $data['bill_paid_by_id'] = null;
            }
            /* ================= IMAGE ================= */

            if (isset($image) && !empty($image)) {
                $move = (new moveBucket())->tmp_to_moveBucket($image, 'activities/');
                if (!$move['status']) {
                    return $move;
                }
                $data['image'] = 'activities/' . $move['file_name'];
            }

            /* ================= CREATE ACTIVITY ================= */
            if (!isset($data['created_by']) || empty($data['created_by'])) {
                $data['created_by'] = auth()->id();
            }
            $activity = Activity::create($data);

            if (($data['bill_paid_by'] ?? null) === 'self') {
                ExpenseModules::create([
                    'title' => 'Meeting',
                    'date' => $data['meeting_date'] ?? now()->toDateString(),
                    'time' => now()->format('H:i'),
                    'price' => $data['billing_amount'] ?? 0,
                    'description' => 'Bill payment for meeting',
                    'status' => 'Recent',
                    'add_by' => auth()->id(),
                    'last_modified_by' => auth()->id(),
                ]);
            }

            /* ================= DEALERS ================= */
            if (!empty($request->dealers)) {
                $dealerData = [];
                foreach ($request->dealers as $dealerId) {
                    $dealerData[] = [
                        'activity_id' => $activity->id,
                        'dealer_id' => $dealerId,
                        'created_at' => now()
                    ];
                }

                DB::table('activity_dealers')->insert($dealerData);
            }

            /* ================= ATTENDEES ================= */
            if (!empty($request->attendees)) {
                $attendeeData = [];
                foreach ($request->attendees as $attendee) {
                    $attendeeData[] = [
                        'activity_id' => $activity->id,
                        'name' => $attendee['name'],
                        'phone' => $attendee['phone'] ?? null,
                        'created_at' => now()
                    ];
                }

                DB::table('activity_attendees')->insert($attendeeData);
            }

            DB::commit();

            return [
                'status' => 'success',
                'message' => 'Activity created successfully',
                'data' => $activity
            ];
        } catch (\Exception $e) {
            DB::rollBack();

            throw $e;
        }
    }
}
