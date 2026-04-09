<?php

namespace App\Services\Lead;

use App\Services\Notification\NotificationService;
use App\Enums\NotificationTypeEnum;

class LeadNotifications
{
    public function Create(NotificationService $notificationService, $lead)
    {
        $notificationService->notify(
            userId: $lead->agent_id,
            title: 'New Lead Created',
            message: 'A new lead has been created',
            type: NotificationTypeEnum::LEAD_CREATED,
            notifiableType: 'App\Models\Lead',
            notifiableId: $lead->id
        );
    }
}
