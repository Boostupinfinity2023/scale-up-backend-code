<?php

namespace App\Console\Commands;

use App\Services\Notification\DueNotificationService;
use Illuminate\Console\Command;

class SendPendingOrderReminders extends Command
{
    protected $signature = 'notifications:pending-orders';

    protected $description = 'Notify sales when a dealer order has stayed pending for 4 days.';

    public function handle(DueNotificationService $notifications): int
    {
        $result = $notifications->sendPendingOrderReminders();

        $this->info(sprintf(
            'Pending order reminders sent: %d, skipped: %d.',
            $result['created'],
            $result['skipped']
        ));

        return self::SUCCESS;
    }
}
