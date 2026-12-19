<?php

namespace App\Console\Commands;

use App\Services\BorrowRequestService;
use App\Services\OverdueService;
use Illuminate\Console\Command;

class RefreshLoans extends Command
{
    protected $signature = 'loans:refresh';

    protected $description = 'Flag overdue loans and close reservations that were never collected';

    public function handle(OverdueService $overdue, BorrowRequestService $requests): int
    {
        $this->info("Expired requests: {$requests->expireStale()}");
        $this->info("Newly overdue lines: {$overdue->flag()}");

        return self::SUCCESS;
    }
}
