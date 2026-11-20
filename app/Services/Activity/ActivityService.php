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
            } else {
                $data['meeting_type'] = $this->normalizeMeetingType($data['meeting_type'] ?? null);
                if (empty($data['payment_status'])) {
                    $data['payment_status'] = 'pending';
                }
            }

            /* ===== customer_role & district: only for specific activity types ===== */
            $roleDistrictTypes = ['rim_test', 'weight_test', 'milestone', 'green_certificate'];
            if (!in_array($data['activity_type'] ?? null, $roleDistrictTypes, true)) {
                $data['customer_role'] = null;
                $data['district']      = null;
            }
            /* ================= IMAGE ================= */
            $move = null;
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

            /* ================= EXPENSE INTEGRATION ================= */
            $actType = strtolower($data['activity_type'] ?? '');
            $shouldCreateExpense = false;
            $expensePrice = 0.0;
            $expenseTitle = 'Meeting';
            $expenseType = 'meeting';
            $expenseDesc = 'Bill payment for meeting';
            $expenseDate = $data['meeting_date'] ?? now()->toDateString();

            if ($actType === 'meeting' && ($data['bill_paid_by'] ?? null) === 'self') {
                $shouldCreateExpense = true;
                $expensePrice = (float) ($data['billing_amount'] ?? 0);
                $expenseTitle = !empty($data['meeting_title']) ? $data['meeting_title'] : 'Meeting';
                $expenseType = 'meeting';
                $expenseDesc = !empty($data['description']) ? $data['description'] : 'Bill payment for meeting';
                $expenseDate = $data['meeting_date'] ?? now()->toDateString();
            } elseif ($actType === 'milestone') {
                // In milestone bill_paid_by is not used; store directly in expense table
                $shouldCreateExpense = true;
                $expensePrice = (float) (!empty($data['cost']) ? $data['cost'] : ($data['billing_amount'] ?? 0));
                $expenseTitle = 'Milestone';
                $expenseType = 'milestone';
                $expenseDesc = !empty($data['description']) ? $data['description'] : 'Milestone celebration expense';
                $expenseDate = $data['meeting_date'] ?? now()->toDateString();
            }

            if ($shouldCreateExpense) {
                $expense = ExpenseModules::create([
                    'activity_id'      => $activity->id,
                    'title'            => $expenseTitle,
                    'type'             => $expenseType,
                    'date'             => $expenseDate,
                    'time'             => now()->format('H:i'),
                    'price'            => $expensePrice,
                    'description'      => $expenseDesc,
                    'status'           => 'Recent',
                    'add_by'           => $activity->created_by ?? auth()->id(),
                    'last_modified_by' => $activity->created_by ?? auth()->id(),
                ]);

                // Also attach activity image in file_buckets for this expense
                if (!empty($activity->image)) {
                    DB::table('file_buckets')->insert([
                        'file_name'    => $activity->image,
                        'size'         => is_array($move) ? ($move['size_kb'] ?? 0) : 0,
                        'hash_id'      => base64_encode($activity->image),
                        'type'         => is_array($move) ? ($move['mime_type'] ?? 'image/jpeg') : 'image/jpeg',
                        'ref_table'    => 'cmp_expense',
                        'ref_id'       => $expense->id,
                        'ip_address'   => request()->ip() ?? '127.0.0.1',
                        'access_type'  => 'public',
                        'storage_type' => 'public',
                        'usr_id'       => $activity->created_by ?? auth()->id() ?? 1,
                        'meta_data'    => json_encode([
                            'hash'         => base64_encode($activity->image),
                            'size'         => is_array($move) ? ($move['size_kb'] ?? 0) : 0,
                            'type'         => is_array($move) ? ($move['mime_type'] ?? 'image/jpeg') : 'image/jpeg',
                            'ref_id'       => $expense->id,
                            'ref_table'    => 'cmp_expense',
                            'access_type'  => 'public',
                            'storage_type' => 'public',
                            'source'       => 'activity',
                            'activity_id'  => $activity->id,
                        ]),
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                }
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
            
            // Delete linked expense and file_buckets if present
            $linkedExpenses = ExpenseModules::where('activity_id', $id)->get();
            if ($linkedExpenses->isNotEmpty()) {
                $linkedIds = $linkedExpenses->pluck('id')->toArray();
                DB::table('file_buckets')->where('ref_table', 'cmp_expense')->whereIn('ref_id', $linkedIds)->delete();
                ExpenseModules::whereIn('id', $linkedIds)->delete();
            }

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

    private function normalizeMeetingType($meetingType): ?string
    {
        $map = [
            'consumer' => 'Consumer',
            'contractor' => 'Contractor',
            'architect' => 'Architects',
            'architects' => 'Architects',
            'mason' => 'Mosan',
            'mosan' => 'Mosan',
            'other' => 'Other',
        ];

        $key = strtolower(trim((string) $meetingType));

        return $map[$key] ?? ($meetingType ?: null);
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
