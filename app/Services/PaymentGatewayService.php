<?php

namespace App\Services;

use App\Contracts\Payable;
use App\Mail\Notice;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\Payments\Paystack;
use App\Services\Payments\Provider;
use App\Services\Payments\TgiPay;
use App\Support\Money;
use App\Support\Staff;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/** Starts payments and settles them. The callback, webhook and scheduler all call settle(). */
class PaymentGatewayService
{
    public const PROVIDERS = ['tgipay' => 'TGI Pay', 'paystack' => 'Paystack'];

    public function __construct(private readonly BookingWorkflowService $workflow) {}

    public function selected(): string
    {
        $provider = (string) Setting::get('payment_provider');

        return isset(self::PROVIDERS[$provider]) ? $provider : 'tgipay';
    }

    public function provider(string $name): Provider
    {
        return match ($name) {
            'tgipay' => app(TgiPay::class),
            'paystack' => app(Paystack::class),
            default => throw new RuntimeException('Unknown payment provider.'),
        };
    }

    /** With no key yet, or payment switched off, bookings go to staff instead. */
    public function isReady(): bool
    {
        return Setting::int('online_payment') === 1 && $this->provider($this->selected())->isConfigured();
    }

    /** @return string address of the checkout page */
    public function start(Payable $payable): string
    {
        if (! $payable->canBePaid()) {
            throw new RuntimeException('This can no longer be paid for.');
        }

        $name = $this->selected();
        $payment = Payment::create([
            'reference' => $payable->paymentPrefix().'-'.Str::upper(Str::random(14)),
            'provider' => $name,
            'payable_type' => $payable->getMorphClass(),
            'payable_id' => $payable->getKey(),
            'amount_kobo' => $payable->amountDueKobo(),
        ]);

        try {
            return $this->provider($name)->start($payable->payerEmail(), $payable->payerName(), $payment->amount_kobo, $payment->reference);
        } catch (\Throwable $e) {
            $payment->update(['status' => 'failed', 'note' => 'Checkout did not open']);
            Log::error('Checkout could not be opened.', ['reference' => $payment->reference, 'reason' => $e->getMessage()]);

            throw new RuntimeException('We could not open the payment page. Please try again in a moment.');
        }
    }

    /**
     * Ask the provider what happened, then record it once. Safe to call any
     * number of times: the callback and the webhook usually both arrive.
     */
    public function settle(string $reference): ?Payment
    {
        $payment = Payment::query()->where('reference', $reference)->first();

        if (! $payment || in_array($payment->status, ['success', 'review'], true)) {
            return $payment;
        }

        $result = $this->provider($payment->provider)->check($reference);

        $changed = DB::transaction(function () use ($payment, $result): bool {
            $fresh = Payment::query()->lockForUpdate()->find($payment->id);

            if (in_array($fresh->status, ['success', 'review'], true)) {
                return false;
            }

            $wrongAmount = ($result->amountKobo !== null && $result->amountKobo !== $fresh->amount_kobo)
                || ($result->currency !== null && $result->currency !== 'NGN');

            // Saved before anything else can fail: money taken is never lost.
            match (true) {
                $result->status === 'success' && ! $wrongAmount => $fresh->update(['status' => 'success', 'paid_at' => now()]),
                $result->status === 'success' => $fresh->update(['status' => 'review', 'paid_at' => now(), 'note' => 'Amount received: '.Money::naira((int) $result->amountKobo).' '.$result->currency]),
                $result->status === 'mismatch' => $fresh->update(['status' => 'review', 'note' => 'The provider returned a different reference']),
                $result->status === 'failed' => $fresh->update(['status' => 'failed']),
                $result->status === 'processing' => $fresh->update(['status' => 'processing']),
                default => null,
            };

            return true;
        });

        $payment->refresh();

        if ($changed && $payment->status === 'success') {
            $this->workflow->paid($payment);
        } elseif ($changed && $payment->status === 'review') {
            $this->workflow->paymentNeedsReview($payment);
        }

        return $payment;
    }

    /** Settle without letting a provider problem reach the guest or the webhook. */
    public function settleQuietly(string $reference): ?Payment
    {
        try {
            return $this->settle($reference);
        } catch (\Throwable $e) {
            Log::error('A payment could not be checked.', ['reference' => $reference, 'reason' => $e->getMessage()]);

            return Payment::query()->where('reference', $reference)->first();
        }
    }
}
