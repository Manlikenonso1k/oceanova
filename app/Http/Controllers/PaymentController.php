<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\Payment;
use App\Models\Quote;
use App\Services\BookingWorkflowService;
use App\Services\PaymentGatewayService;
use App\Services\Payments\Paystack;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Where guests and payment providers come back. Nothing they send is trusted: every payment is checked with the provider. */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentGatewayService $payments) {}

    public function tgiCallback(Request $request): RedirectResponse
    {
        return $this->comeBack($this->tgiReference($request), 'tgipay');
    }

    public function paystackCallback(Request $request): RedirectResponse
    {
        return $this->comeBack((string) $request->query('reference', $request->query('trxref', '')), 'paystack');
    }

    public function tgiWebhook(Request $request): Response
    {
        $this->settle($this->tgiReference($request), 'tgipay');

        return response('OK');
    }

    public function paystackWebhook(Request $request, Paystack $paystack): Response
    {
        if (! $paystack->signatureIsValid($request->getContent(), (string) $request->header('x-paystack-signature'))) {
            return response('Unauthorized', 401);
        }

        if ($request->json('event') === 'charge.success') {
            $this->settle((string) $request->json('data.reference'), 'paystack');
        }

        // Any other answer makes the provider send it again and again.
        return response('OK');
    }

    private function tgiReference(Request $request): string
    {
        foreach (['ref', 'reference', 'transactionReference', 'data.transactionReference'] as $key) {
            if (is_string($value = $request->input($key)) && $value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function settle(string $reference, string $provider): ?Payment
    {
        return Payment::query()->where('reference', $reference)->where('provider', $provider)->exists()
            ? $this->payments->settleQuietly($reference) : null;
    }

    private function comeBack(string $reference, string $provider): RedirectResponse
    {
        $payment = $this->settle($reference, $provider);

        if (! $payment) {
            return redirect()->route('home')->with('error', 'We could not find that payment. If you were charged, please contact us.');
        }

        [$kind, $text] = match ($payment->status) {
            'success' => ['success', 'Thank you. Your payment has been received.'],
            'failed' => ['error', 'The payment did not go through. You have not been charged by us.'],
            'review' => ['error', 'We received your payment but need to check it. Our team will contact you.'],
            default => ['notice', 'Your payment is still being processed. We will email you when it is confirmed. Please do not pay again.'],
        };

        $item = $payment->payable;
        $url = match (true) {
            $item instanceof Membership => $payment->status === 'success' ? BookingWorkflowService::membershipUrl($item) : route('membership'),
            $item instanceof Quote => BookingWorkflowService::quoteUrl($item),
            $item !== null => BookingWorkflowService::bookingUrl($item),
            default => route('home'),
        };

        return redirect()->to($url)->with($kind, $text);
    }
}
