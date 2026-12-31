<?php

namespace App\Http\Controllers;

use App\Contracts\Payable;
use App\Models\Membership;
use App\Models\Promotion;
use App\Models\RoomBooking;
use App\Models\SpaceBooking;
use App\Services\BookingWorkflowService;
use App\Services\PaymentGatewayService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** What room and tent booking forms have in common. */
trait TakesBookings
{
    private function guestRules(): array
    {
        return [
            'guest_name' => ['required', 'string', 'max:255'],
            'guest_email' => ['required', 'email', 'max:255'],
            'guest_phone' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'member_number' => ['nullable', 'string', 'max:20'],
            'promo_code' => ['nullable', 'string', 'max:40'],
        ];
    }

    /** The number only works together with the email on the membership. */
    private function member(array $data): ?Membership
    {
        if (blank($data['member_number'] ?? null)) {
            return null;
        }

        return Membership::findValid($data['member_number'], $data['guest_email'] ?? '')
            ?? throw ValidationException::withMessages(['member_number' => 'We could not match an active membership to that number and email address.']);
    }

    private function promo(array $data): ?string
    {
        $code = Str::upper(trim((string) ($data['promo_code'] ?? '')));

        if ($code !== '' && ! Promotion::query()->running()->where('code', $code)->exists()) {
            throw ValidationException::withMessages(['promo_code' => 'That offer code is not running right now.']);
        }

        return $code ?: null;
    }

    private function priceJson(array $price, bool $free, bool $priced): array
    {
        return [
            'available' => $free,
            'priced' => $priced,
            'lines' => array_map(fn (array $l): array => ['label' => $l['label'].($l['unit'] ? ", {$l['quantity']} ".Str::plural($l['unit'], $l['quantity']) : ''), 'amount' => Money::naira($l['total_kobo'])], $price['lines']),
            'discount' => $price['discount_kobo'] ? ['label' => $price['discount_label'], 'amount' => '−'.Money::naira($price['discount_kobo'])] : null,
            'total' => $priced ? Money::naira($price['total_kobo']) : 'Price on request',
        ];
    }

    private function checkoutOrRequest(RoomBooking|SpaceBooking $booking, BookingWorkflowService $workflow, PaymentGatewayService $payments): RedirectResponse
    {
        if ($booking->status !== 'pending_payment') {
            $workflow->announceRequest($booking);

            return redirect()->to(BookingWorkflowService::bookingUrl($booking))->with('success', 'Your request has been sent.');
        }

        return $this->pay($booking, $payments, BookingWorkflowService::bookingUrl($booking));
    }

    private function pay(Payable $payable, PaymentGatewayService $payments, string $fallback): RedirectResponse
    {
        try {
            return redirect()->away($payments->start($payable));
        } catch (RuntimeException $e) {
            return redirect()->to($fallback)->with('error', $e->getMessage());
        }
    }
}
