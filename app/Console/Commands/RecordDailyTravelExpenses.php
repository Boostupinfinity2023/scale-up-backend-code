<?php

namespace App\Console\Commands;

use App\Services\Expense\ExpenseService;
use Illuminate\Console\Command;

class RecordDailyTravelExpenses extends Command
{
    protected $signature = 'expense:add-daily-travel {date? : Travel date to close, defaults to yesterday}';

    protected $description = 'Add a travel expense for each user who travelled on the day that just ended.';

    public function handle(ExpenseService $expenseService): int
    {
        $result = $expenseService->recordDailyTravelExpenses($this->argument('date'));

        $this->info(sprintf(
            'Travel expenses for %s. Users with locations: %d, added: %d, skipped: %d.',
            $result['date'],
            $result['users'],
            $result['created'],
            $result['skipped']
        ));

        return self::SUCCESS;
    }
}
