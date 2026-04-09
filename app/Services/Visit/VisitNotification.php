<?php

namespace App\Services\Visit;

use App\Enums\NotificationTypeEnum;
use App\Services\Notification\NotificationService;


class VisitNotification
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function create($visit)
    {
        $typeMap = [
            'visit'   => NotificationTypeEnum::VISIT_CREATED,
            'Re-Visit' => NotificationTypeEnum::REVISIT_CREATED,
        ];

        $type = $typeMap[$visit->visit_type] ?? NotificationTypeEnum::VISIT_CREATED;

        $this->notificationService->notify(
            userId: $visit->user_id,
            title: 'Visit Created',
            message: 'A new visit has been assigned to you',
            type: $type,
            notifiableType: 'visit_schedules',
            notifiableId: $visit->id
        );
    }
}
