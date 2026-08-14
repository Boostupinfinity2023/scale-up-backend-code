<?php

namespace App\Console\Commands;

use App\Services\Users\DisableAutoCheckoutService;
use Illuminate\Console\Command;

class ExpireDisableAutoCheckoutRequests extends Command
{
    protected $signature = 'attendance:expire-disable-auto-checkout';

    protected $description = 'Mark pending disable-auto-checkout requests as expired at the end of the attendance day.';

    public function handle(DisableAutoCheckoutService $service): int
    {
        $expired = $service->expirePendingRequests();

        $this->info(sprintf('Expired %d pending disable auto checkout request(s).', $expired));

        return self::SUCCESS;
    }
}
