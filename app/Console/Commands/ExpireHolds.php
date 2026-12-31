<?php

namespace App\Console\Commands;

use App\Services\BookingWorkflowService;
use Illuminate\Console\Command;

class ExpireHolds extends Command
{
    protected $signature = 'bookings:expire-holds';

    protected $description = 'Free the dates of guests who left the payment page';

    public function handle(BookingWorkflowService $workflow): int
    {
        $this->info($workflow->expireHolds().' holds released.');

        return self::SUCCESS;
    }
}
