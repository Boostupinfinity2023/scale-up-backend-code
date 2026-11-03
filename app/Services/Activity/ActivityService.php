<?php

namespace App\Services\Activity;

use App\Models\Activity\Activity;
use App\Models\Expense\ExpenseModules;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Services\Media\moveBucket;
use App\Traits\UserHierarchy;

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

            if (($data['activity_type'] ?? null) !== 'meeting') {
                $data['payment_status'] = null;
                $data['meeting_type'] = null;
            } elseif (empty($data['payment_status'])) {
                $data['payment_status'] = 'pending';
            }

            /* ===== customer_role & district: only for specific activity types ===== */
            $roleDistrictTypes = ['rim_test', 'weight_test', 'milestone', 'green_certificate'];
            if (!in_array($data['activity_type'] ?? null, $roleDistrictTypes, true)) {
                $data['customer_role'] = null;
                $data['district']      = null;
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
                $actType = strtolower($data['activity_type'] ?? 'meeting');
                $expenseType = in_array($actType, ['night', 'meeting', 'milestone', 'other'], true) ? $actType : 'meeting';

                ExpenseModules::create([
                    'title' => 'Meeting',
                    'type' => $expenseType,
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

    public function updatePaymentStatus($id, string $paymentStatus)
    {
        $activity = $this->findScopedActivity($id);

        if (!$activity) {
            return [
                'status' => 'error',
                'message' => 'Activity not found',
                'data' => [],
                'code' => 404,
            ];
        }

        if ($activity->activity_type !== 'meeting') {
            return [
                'status' => 'error',
                'message' => 'Payment status can only be updated for meetings',
                'data' => [],
                'code' => 400,
            ];
        }

        Activity::where('id', $id)->update([
            'payment_status' => $paymentStatus,
        ]);

        $this->forgetActivityCache($id);

        $updated = Activity::find($id);

        return [
            'status' => 'success',
            'message' => 'Payment status updated successfully',
            'data' => $updated,
        ];
    }

    public function delete($id)
    {
        $activity = $this->findScopedActivity($id);

        if (!$activity) {
            return [
                'status' => 'error',
                'message' => 'Activity not found',
                'data' => [],
                'code' => 404,
            ];
        }

        DB::beginTransaction();

        try {
            DB::table('activity_dealers')->where('activity_id', $id)->delete();
            DB::table('activity_attendees')->where('activity_id', $id)->delete();
            Activity::where('id', $id)->delete();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            throw $e;
        }

        $this->forgetActivityCache($id);

        return [
            'status' => 'success',
            'message' => 'Activity deleted successfully',
            'data' => [],
        ];
    }

    private function findScopedActivity($id)
    {
        $query = DB::table('activities as a')
            ->leftJoin('users as u', 'a.created_by', '=', 'u.id')
            ->where('a.id', $id);

        $query = UserHierarchy::applyUserScope($query, 'u');

        return $query->select('a.*')->first();
    }

    private function forgetActivityCache($id): void
    {
        Cache::forget(implode(':', [
            'activity',
            'detail',
            $id,
            'viewer',
            auth()->id() ?? 'guest',
        ]));
    }
}
