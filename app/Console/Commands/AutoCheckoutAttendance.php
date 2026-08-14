<?php

namespace App\Console\Commands;

use App\Services\Users\AttendanceService;
use Illuminate\Console\Command;

class AutoCheckoutAttendance extends Command
{
    protected $signature = 'attendance:auto-checkout';

    protected $description = 'Automatically clock out users who are still clocked in at 7:00 PM, unless they have an approved disable-auto-checkout request.';

    public function handle(AttendanceService $attendanceService): int
    {
        $result = $attendanceService->autoCheckoutOpenAttendances();

        $this->info(sprintf(
            'Auto checkout completed for %s. Eligible: %d, checked out: %d.',
            $result['date'],
            $result['eligible'],
            $result['checked_out']
        ));

        return self::SUCCESS;
    }
}
