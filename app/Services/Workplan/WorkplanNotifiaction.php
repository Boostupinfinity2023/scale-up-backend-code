<?php

namespace App\Services\Workplan;

use App\Services\Notification\NotificationService;
use App\Enums\NotificationTypeEnum;

class WorkplanNotifiaction
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function create($workplan)
    {
        $this->notificationService->notify(
            userId: $workplan->user_id,
            title: 'Workplan Created',
            message: 'A new workplan has been created',
            type: NotificationTypeEnum::WORKPLAN_CREATED,
            notifiableType: 'usr_work_plans',
            notifiableId: $workplan->id
        );
    }
}
