<?php

namespace App\Services\Notification;

use App\Models\Notifications\Notification;
use App\Models\Users\Visit_Schedule;
use App\Models\Workplan;
use App\Models\Announcement\Announcement;
use App\Models\Announcement\AnnouncementUser;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Notificationlist
{
    public function getFeed(int $userId, string $dateFrom, string $dateTo, ?string $type, int $page, int $perPage): array
    {
        $sections = [];
        $all      = is_null($type);

        if ($all || $type === 'birthday')     $sections['upcoming_birthdays'] = $this->getBirthdays($userId, $dateFrom, $dateTo, $page, $perPage);
        if ($all || $type === 'visit')        $sections['visit_reminders']    = $this->getVisits($userId, $dateFrom, $dateTo, 'visit', $page, $perPage);
        if ($all || $type === 'revisit')      $sections['revisit_reminders']  = $this->getVisits($userId, $dateFrom, $dateTo, 'revisit', $page, $perPage);
        if ($all || $type === 'workplan')     $sections['work_plan']          = $this->getWorkplans($userId, $dateFrom, $dateTo, $page, $perPage);
        if ($all || $type === 'announcement') $sections['announcements']      = $this->getAnnouncements($userId, $dateFrom, $dateTo, $page, $perPage);
        if ($all || $type === 'followup')     $sections['followups']          = $this->getFollowups($userId, $dateFrom, $dateTo, $page, $perPage);
        if ($all || $type === 'delivery')     $sections['deliveries']         = $this->getDeliveries($userId, $dateFrom, $dateTo, $page, $perPage);

        return $sections;
    }

    // ─────────────────────────────────────────
    // BIRTHDAYS
    // ─────────────────────────────────────────
    private function getBirthdays(int $userId, string $dateFrom, string $dateTo, int $page, int $perPage): array
    {
        $dateFrom = Carbon::today()->toDateString();
        $dateTo   = Carbon::now()->endOfMonth()->toDateString();

        $from = Carbon::parse($dateFrom);
        $to   = Carbon::parse($dateTo);

        // Collect all MM-DD values in the date range
        $monthDays = [];
        $cursor = $from->copy();

        while ($cursor->lte($to)) {
            $monthDays[] = $cursor->format('m-d');
            $cursor->addDay();
        }

        if (empty($monthDays)) {
            return $this->wrap(collect(), 0, $page, $perPage, false);
        }

        $placeholders = implode(',', array_fill(0, count($monthDays), '?'));

        $query = DB::table('companies')
            ->join('usr_assigned_company as uac', 'uac.cmp_id', '=', 'companies.id')
            ->where('uac.usr_id', $userId)
            ->whereNotNull('companies.dob')
            ->whereRaw(
                "DATE_FORMAT(companies.dob, '%m-%d') IN ($placeholders)",
                $monthDays
            )
            ->orderByRaw("DATE_FORMAT(companies.dob, '%m-%d') ASC")
            ->select([
                'companies.id',
                'companies.owner_name as name',
                'companies.phone',
                'companies.address',
                DB::raw("DATE_FORMAT(companies.dob, '%d-%m-%Y') as birthday"),
                DB::raw("CONCAT(YEAR(NOW()), '-', DATE_FORMAT(companies.dob, '%m-%d')) as next_birthday"),
                DB::raw("DATE_FORMAT(companies.dob, '%m-%d') as birth_md"),
            ]);

        $total = $query->count();

        $items = $query->forPage($page, $perPage)->get()->map(function ($contact) {

            $birthdayThisYear = Carbon::createFromFormat(
                'm-d',
                $contact->birth_md
            )->setYear(now()->year);

            $daysUntil = (int) now()
                ->startOfDay()
                ->diffInDays($birthdayThisYear, false);

            return [
                'id'         => $contact->id,
                'name'       => $contact->name,
                'phone'      => $contact->phone,
                'address'    => $contact->address,
                'birthday'   => $contact->birthday,
                'days_until' => $daysUntil >= 0 ? $daysUntil : null,
                'is_today'   => $daysUntil === 0,
            ];
        });

        $hasMore = ($page * $perPage) < $total;

        return $this->wrap($items, $total, $page, $perPage, $hasMore);
    }

    private function getVisits(int $userId, string $dateFrom, string $dateTo, string $visitType, int $page, int $perPage): array
    {
        $notifType = $visitType === 'visit' ? '3' : '4';

        // Step 1: Fetch from notifications table
        $query = Notification::with('type')
            ->where('usr_id', $userId)
            ->where('type_id', $notifType)
            // ->whereHas('type', fn($q) => $q->where('type', $notifType))
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->orderBy('created_at', 'desc');

        $total   = $query->count();
        $items   = $query->forPage($page, $perPage)->get();
        $hasMore = ($page * $perPage) < $total;

        // Step 2: Attach visit_schedule details from notifiable_id
        $items = $items->map(function ($notification) {
            $visit = Visit_Schedule::find($notification->notifiable_id);

            $referenceName  = $visit ? $this->resolveReferenceName($visit->reference_type, $visit->reference_id) : null;
            $referencePhone = $visit ? $this->resolveReferencePhone($visit->reference_type, $visit->reference_id) : null;

            return [
                'notification_id'  => $notification->id,
                'title'            => $notification->title,
                'message'          => $notification->message,
                'is_read'          => $notification->is_read,
                'read_at'          => $notification->read_at,
                'priority'         => $notification->priority,
                'created_at'       => Carbon::parse($notification->created_at)->format('d-m-Y h:i A'),
                // Visit details
                'reference_name'   => $referenceName,
                'reference_phone'  => $referencePhone,
                'location'         => $visit?->location,
                'visit_mode'       => $visit?->visit_mode,
                'purpose'          => $visit?->purpose,
                'status'           => $visit?->status,
                'date_label'       => $visit?->followup_date_from
                    ? Carbon::parse($visit->followup_date_from)->format('d-m-Y')
                    : null,
                'time_label'       => $visit?->time
                    ? Carbon::parse($visit->time)->format('h:i A')
                    : null,
            ];
        });

        return $this->wrap($items, $total, $page, $perPage, $hasMore);
    }

    // ─────────────────────────────────────────
    // WORKPLANS
    // notifications table → notifiable_type = 'workplan'
    // ─────────────────────────────────────────
    private function getWorkplans(int $userId, string $dateFrom, string $dateTo, int $page, int $perPage): array
    {
        // Step 1: Fetch from notifications table
        $query = Notification::with('type')
            ->where('usr_id', $userId)
            ->where('notifiable_type', 'usr_work_plans')
            ->whereHas('type', fn($q) => $q->where('type', 'workplan.created'))
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->orderBy('created_at', 'desc');

        $total   = $query->count();
        $items   = $query->forPage($page, $perPage)->get();
        $hasMore = ($page * $perPage) < $total;

        // Step 2: Attach workplan details from notifiable_id
        $items = $items->map(function ($notification) {
            $wp = Workplan::find($notification->notifiable_id);

            return [
                'notification_id' => $notification->id,
                'title'           => $notification->title,
                'message'         => $notification->message,
                'is_read'         => $notification->is_read,
                'read_at'         => $notification->read_at,
                'priority'        => $notification->priority,
                'created_at'      => Carbon::parse($notification->created_at)->format('d-m-Y h:i A'),
                // Workplan details
                'city'            => $wp?->city,
                'state'           => $wp?->state,
                'day'             => $wp?->date ? Carbon::parse($wp->date)->format('d') : null,
                'month'           => $wp?->date ? Carbon::parse($wp->date)->format('M') : null,
                'date'            => $wp?->date ? Carbon::parse($wp->date)->format('d M') : null,
                'full_date'       => $wp?->date ? Carbon::parse($wp->date)->toDateString() : null,
            ];
        });

        return $this->wrap($items, $total, $page, $perPage, $hasMore);
    }

    // ─────────────────────────────────────────
    // ANNOUNCEMENTS
    // notifications table → notifiable_type = 'announcement'
    // ─────────────────────────────────────────
    private function getAnnouncements(int $userId, string $dateFrom, string $dateTo, int $page, int $perPage): array
    {
        // Step 1: Fetch from notifications table
        $query = Notification::with('type')
            ->where('usr_id', $userId)
            ->where(function ($q) {
                $q->where('notifiable_type', 'announcement')
                    ->orWhere('notifiable_type', 'announcements');
            })
            ->whereHas('type', function ($q) {
                $q->where('type', 'announcement.created');
            })
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->orderBy('created_at', 'desc');

        $total   = $query->count();
        $items   = $query->forPage($page, $perPage)->get();
        $hasMore = ($page * $perPage) < $total;

        // Step 2: Attach announcement details from notifiable_id
        $items = $items->map(function ($notification) {
            $announcement = Announcement::find($notification->notifiable_id);

            $body = $announcement?->message
                ? trim(html_entity_decode(strip_tags($announcement->message)))
                : $notification->message;

            return [
                'notification_id' => $notification->id,
                'title'           => $notification->title,
                'message'         => $notification->message,
                'is_read'         => $notification->is_read,
                'read_at'         => $notification->read_at,
                'priority'        => $notification->priority,
                'created_at'      => Carbon::parse($notification->created_at)->format('d-m-Y h:i A'),
                'announcement_type' => $announcement?->type,
                'body'            => $body,
                'file_name'       => $announcement?->file_name,
                'file_path'       => $announcement?->file_path
                    ? asset('storage/' . $announcement->file_path)
                    : null,
                'file_type'       => $announcement?->file_type,
                'date_label'      => $announcement?->start_at
                    ? Carbon::parse($announcement->start_at)->format('d-m-Y')
                    : null,
                'time_label'      => $announcement?->start_at
                    ? Carbon::parse($announcement->start_at)->format('h:i A')
                    : null,
            ];
        });

        return $this->wrap($items, $total, $page, $perPage, $hasMore);
    }

    // ─────────────────────────────────────────
    // FOLLOWUPS
    // notifications table → notifiable_type = 'lead_comments', type = 'followup'
    // ─────────────────────────────────────────
    private function getFollowups(int $userId, string $dateFrom, string $dateTo, int $page, int $perPage): array
    {
        $query = Notification::with('type')
            ->where('usr_id', $userId)
            ->where('notifiable_type', 'lead_comments')
            ->whereHas('type', fn($q) => $q->where('type', 'followup'))
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->orderBy('created_at', 'desc');

        $total   = $query->count();
        $items   = $query->forPage($page, $perPage)->get();
        $hasMore = ($page * $perPage) < $total;

        $items = $items->map(function ($notification) {
            $comment = DB::table('lead_comments')->where('id', $notification->notifiable_id)->first();

            // Resolve lead name & phone from the comment's source
            $leadName  = null;
            $leadPhone = null;

            if ($comment) {
                if (in_array($comment->source_type, ['lead', 'calling'])) {
                    $lead      = DB::table('leads')->where('id', $comment->source_id)->first();
                    $leadName  = $lead?->customer_name;
                    $leadPhone = $lead?->phone_number;
                } elseif ($comment->source_type === 'visit') {
                    $visit = DB::table('visit_schedules')->where('id', $comment->source_id)->first();
                    if ($visit && $visit->reference_type === 'lead') {
                        $lead      = DB::table('leads')->where('id', $visit->reference_id)->first();
                        $leadName  = $lead?->customer_name;
                        $leadPhone = $lead?->phone_number;
                    }
                }
            }

            return [
                'notification_id' => $notification->id,
                'title'           => $notification->title,
                'message'         => $notification->message,
                'is_read'         => $notification->is_read,
                'read_at'         => $notification->read_at,
                'priority'        => $notification->priority,
                'created_at'      => Carbon::parse($notification->created_at)->format('d-m-Y h:i A'),
                // Comment details
                'comment'         => $comment?->comment,
                'source_type'     => $comment?->source_type,
                'lead_name'       => $leadName,
                'lead_phone'      => $leadPhone,
                'followup_date'   => $comment?->followup_date
                    ? Carbon::parse($comment->followup_date)->format('d-m-Y')
                    : null,
                'followup_time'   => $comment?->followup_time
                    ? Carbon::parse($comment->followup_time)->format('h:i A')
                    : null,
            ];
        });

        return $this->wrap($items, $total, $page, $perPage, $hasMore);
    }

    private function getDeliveries(int $userId, string $dateFrom, string $dateTo, int $page, int $perPage): array
    {
        $query = Notification::with('type')
            ->where('usr_id', $userId)
            ->where('notifiable_type', 'dealer_order')
            ->whereHas('type', fn ($q) => $q->where('type', 'dealer.delivery'))
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->orderBy('created_at', 'desc');

        $total = $query->count();
        $items = $query->forPage($page, $perPage)->get();
        $hasMore = ($page * $perPage) < $total;

        $items = $items->map(function ($notification) {
            $order = DB::table('dealer_order')
                ->leftJoin('companies', 'companies.id', '=', 'dealer_order.dealer_id')
                ->where('dealer_order.id', $notification->notifiable_id)
                ->first([
                    'dealer_order.id',
                    'dealer_order.delivery_status',
                    'dealer_order.expected_date',
                    'companies.owner_name as dealer_name',
                ]);

            return [
                'notification_id' => $notification->id,
                'title' => $notification->title,
                'message' => $notification->message,
                'is_read' => $notification->is_read,
                'read_at' => $notification->read_at,
                'priority' => $notification->priority,
                'created_at' => Carbon::parse($notification->created_at)->format('d-m-Y h:i A'),
                'order_id' => $order?->id,
                'dealer_name' => $order?->dealer_name,
                'delivery_status' => $order?->delivery_status,
                'expected_date' => $order?->expected_date,
            ];
        });

        return $this->wrap($items, $total, $page, $perPage, $hasMore);
    }

    // ─────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────
    private function wrap($items, int $total, int $page, int $perPage, bool $hasMore): array
    {
        return [
            'items' => $items,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'has_more'     => $hasMore,
                'next_page'    => $hasMore ? $page + 1 : null,
            ],
        ];
    }

    private function resolveReferenceName(?string $type, ?int $id): ?string
    {
        if (!$type || !$id) return null;
        return match ($type) {
            'lead'    => DB::table('leads')->where('id', $id)->value('customer_name'),
            'company' => DB::table('companies')->where('id', $id)->value('owner_name'),
            default   => null,
        };
    }

    private function resolveReferencePhone(?string $type, ?int $id): ?string
    {
        if (!$type || !$id) return null;
        return match ($type) {
            'lead'    => DB::table('leads')->where('id', $id)->value('phone_number'),
            'company' => DB::table('companies')->where('id', $id)->value('phone'),
            default   => null,
        };
    }
}
