<?php

namespace App\Console\Commands;

use App\Services\Notification\DueNotificationService;
use Illuminate\Console\Command;

class SendDueLeadFollowups extends Command
{
    protected $signature = 'notifications:lead-followups';

    protected $description = 'Notify the sales person when a calling follow-up is due.';

    public function handle(DueNotificationService $notifications): int
    {
        $result = $notifications->sendDueLeadFollowups();

        $this->info(sprintf(
            'Lead follow-ups sent: %d, skipped: %d.',
            $result['created'],
            $result['skipped']
        ));

        return self::SUCCESS;
    }
}
