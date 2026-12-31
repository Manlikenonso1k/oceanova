<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\BookingWorkflowService;
use App\Services\PaymentGatewayService;
use Illuminate\Console\Command;

class CheckPayments extends Command
{
    protected $signature = 'payments:check';

    protected $description = 'Ask the provider about unfinished payments, in case a guest closed the browser';

    public function handle(PaymentGatewayService $payments, BookingWorkflowService $workflow): int
    {
        // Newest first, so old abandoned checkouts never crowd out fresh ones.
        Payment::query()->whereIn('status', ['initiated', 'processing'])
            ->where('created_at', '>=', now()->subDays(2))->where('created_at', '<=', now()->subMinutes(2))
            ->latest('id')->limit(50)->get()
            ->each(fn (Payment $payment) => $payments->settleQuietly($payment->reference));

        // Paid, but the server stopped before the booking was completed.
        Payment::query()->where('status', 'success')->whereNull('handled_at')->where('paid_at', '<=', now()->subMinutes(5))
            ->limit(20)->get()->each(fn (Payment $payment) => $workflow->paid($payment));

        return self::SUCCESS;
    }
}
