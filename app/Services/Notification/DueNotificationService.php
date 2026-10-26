<?php

namespace App\Services\Notification;

use App\Enums\NotificationTypeEnum;
use App\Models\Dealer\DealerOrder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DueNotificationService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    public function sendDueLeadFollowups(): array
    {
        $now = Carbon::now('Asia/Kolkata');
        $today = $now->toDateString();

        $callingUserIds = DB::table('users')
            ->join('usr_roles', 'usr_roles.id', '=', 'users.role_id')
            ->where('usr_roles.role_code', 'calling_department')
            ->pluck('users.id');

        $comments = DB::table('lead_comments')
            ->whereNotNull('followup_date')
            ->whereDate('followup_date', $today)
            ->where(function ($query) use ($now) {
                $query->whereNull('followup_time')
                    ->orWhere('followup_time', '<=', $now->format('H:i:s'));
            })
            ->where(function ($query) use ($callingUserIds) {
                $query->where('source_type', 'calling');
                if ($callingUserIds->isNotEmpty()) {
                    $query->orWhereIn('added_by', $callingUserIds);
                }
            })
            ->orderByDesc('id')
            ->get();

        $created = 0;
        $skipped = 0;

        foreach ($comments as $comment) {
            $leadId = $this->leadIdFromComment($comment);
            if (!$leadId || !$this->isLatestFollowup($comment, $leadId)) {
                $skipped++;
                continue;
            }

            $alreadySent = DB::table('notifications')
                ->where('notifiable_type', 'lead_comments')
                ->where('notifiable_id', $comment->id)
                ->where('type_id', $this->typeId(NotificationTypeEnum::FOLLOWUP))
                ->exists();

            if ($alreadySent) {
                $skipped++;
                continue;
            }

            $lead = DB::table('leads')->where('id', $leadId)->first([
                'id',
                'customer_name',
                'address',
                'district',
                'state',
                'agent_id',
            ]);

            if (!$lead || empty($lead->agent_id)) {
                $skipped++;
                continue;
            }

            $location = collect([$lead->address, $lead->district, $lead->state])
                ->map(fn ($value) => trim((string) $value))
                ->filter()
                ->implode(', ');

            $message = sprintf(
                'Follow-up required today for Lead – %s, %s, %s.',
                $lead->customer_name ?: 'Customer',
                $location !== '' ? $location : 'Location not set',
                $lead->id
            );

            $sent = $this->notifyUsers(
                SalesRecipients::forUser((int) $lead->agent_id),
                'Follow-up Reminder',
                $message,
                NotificationTypeEnum::FOLLOWUP,
                'lead_comments',
                (int) $comment->id
            );

            $sent > 0 ? $created += $sent : $skipped++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    public function notifyDeliveryStatus(DealerOrder $order, string $label, string $title = 'Dealer Delivery'): int
    {
        $dealer = DB::table('companies')->where('id', $order->dealer_id)->first(['owner_name', 'company_name']);
        $dealerName = trim((string) ($dealer?->owner_name ?? ''));
        if ($dealerName === '') {
            $dealerName = trim((string) ($dealer?->company_name ?? ''));
        }
        if ($dealerName === '') {
            $dealerName = 'Dealer';
        }

        return $this->notifyUsers(
            SalesRecipients::forUser((int) $order->created_by),
            $title,
            $dealerName . ' – ' . $label,
            NotificationTypeEnum::DEALER_DELIVERY,
            'dealer_order',
            (int) $order->id
        );
    }

    public function sendPendingOrderReminders(): array
    {
        $cutoff = Carbon::now('Asia/Kolkata')->subDays(4)->endOfDay();
        $typeId = $this->typeId(NotificationTypeEnum::DEALER_DELIVERY);

        $orders = DealerOrder::query()
            ->where(function ($query) {
                $query->whereNull('delivery_status')
                    ->orWhere('delivery_status', 'pending');
            })
            ->where('created_at', '<=', $cutoff)
            ->get();

        $created = 0;
        $skipped = 0;

        foreach ($orders as $order) {
            $alreadySent = DB::table('notifications')
                ->where('notifiable_type', 'dealer_order')
                ->where('notifiable_id', $order->id)
                ->where('type_id', $typeId)
                ->where('title', 'Order pending for 4 days')
                ->exists();

            if ($alreadySent) {
                $skipped++;
                continue;
            }

            $sent = $this->notifyDeliveryStatus($order, 'Order pending for 4 days', 'Order pending for 4 days');
            $sent > 0 ? $created += $sent : $skipped++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    private function notifyUsers(array $userIds, string $title, string $message, string $type, string $notifiableType, int $notifiableId): int
    {
        $sent = 0;

        foreach (array_unique($userIds) as $userId) {
            $this->notifications->notify(
                userId: (int) $userId,
                title: $title,
                message: $message,
                type: $type,
                notifiableType: $notifiableType,
                notifiableId: $notifiableId
            );
            $sent++;
        }

        return $sent;
    }

    private function typeId(string $type): ?int
    {
        $id = DB::table('notification_types')->where('type', $type)->value('id');

        return $id ? (int) $id : null;
    }

    private function leadIdFromComment(object $comment): ?int
    {
        if (in_array($comment->source_type, ['lead', 'calling'], true)) {
            return (int) $comment->source_id;
        }

        if ($comment->source_type === 'visit') {
            $visit = DB::table('visit_schedules')
                ->where('id', $comment->source_id)
                ->first(['reference_type', 'reference_id']);

            if ($visit && strtolower((string) $visit->reference_type) === 'lead') {
                return (int) $visit->reference_id;
            }
        }

        return null;
    }

    private function isLatestFollowup(object $comment, int $leadId): bool
    {
        $latestId = DB::table('lead_comments')
            ->whereNotNull('followup_date')
            ->where(function ($query) use ($leadId) {
                $query->where(function ($lead) use ($leadId) {
                    $lead->whereIn('source_type', ['lead', 'calling'])
                        ->where('source_id', $leadId);
                })->orWhere(function ($visit) use ($leadId) {
                    $visit->where('source_type', 'visit')
                        ->whereIn('source_id', function ($sub) use ($leadId) {
                            $sub->select('id')
                                ->from('visit_schedules')
                                ->whereRaw('LOWER(reference_type) = ?', ['lead'])
                                ->where('reference_id', $leadId);
                        });
                });
            })
            ->max('id');

        return (int) $latestId === (int) $comment->id;
    }
}
