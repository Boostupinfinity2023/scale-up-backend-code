<?php

namespace App\Services\Notification;

use App\Models\Notifications\Notification;
use App\Models\Notifications\NotificationType;

class NotificationService
{
    public function create(array $data): Notification
    {
        return Notification::create([
            'usr_id'          => $data['usr_id'],
            'type_id'         => $data['type_id'] ?? null,
            'notifiable_type' => $data['notifiable_type'] ?? null,
            'notifiable_id'   => $data['notifiable_id'] ?? null,
            'title'           => $data['title'],
            'message'         => $data['message'],
            'priority'        => $data['priority'] ?? 'normal',
            'is_read'         => false,
            'read_at'         => null,
        ]);
    }

    public function notify(
        int $userId,
        string $title,
        string $message,
        ?string $type = null,
        ?string $notifiableType = null,
        ?int $notifiableId = null,
        string $priority = 'normal'
    ): Notification {

        $typeId = null;

        if ($type) {
            $typeId = NotificationType::where('type', $type)->value('id');
        }

        return $this->create([
            'usr_id'          => $userId,
            'type_id'         => $typeId,
            'notifiable_type' => $notifiableType,
            'notifiable_id'   => $notifiableId,
            'title'           => $title,
            'message'         => $message,
            'priority'        => $priority,
        ]);
    }
}
