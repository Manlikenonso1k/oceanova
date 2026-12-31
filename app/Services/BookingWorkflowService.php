<?php

namespace App\Services;

use App\Mail\Notice;
use App\Models\GroupEnquiry;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\RoomBooking;
use App\Models\RoomType;
use App\Models\Setting;
use App\Models\Space;
use App\Models\SpaceBooking;
use App\Support\LagosClock;
use App\Support\Money;
use App\Support\Staff;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** The only place that changes the status of a booking, quote or membership. */
class BookingWorkflowService
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public static function reference(string $prefix): string
    {
        return $prefix.'-'.Str::upper(Str::random(8));
    }

    /** @param array<string, mixed> $guest */
    public function requestRoom(RoomType $type, string $start, string $end, array $guest, array $price, bool $hold): RoomBooking
    {
        return $this->availability->exclusively(function () use ($type, $start, $end, $guest, $price, $hold): RoomBooking {
            $free = $this->availability->freeRoomIds($type, $start, $end);

            if ($free === []) {
                throw ValidationException::withMessages(['starts_on' => 'That room has just been taken for those dates. Please try other dates.']);
            }

            return RoomBooking::create([
                ...$guest, ...$this->priceColumns($price), ...$this->holdColumns($hold),
                'reference' => self::reference('RM'), 'room_type_id' => $type->id, 'room_id' => $free[0], 'starts_on' => $start, 'ends_on' => $end,
            ]);
        });
    }

    /** @param array<string, mixed> $guest */
    public function requestSpace(Space $space, string $start, string $end, array $guest, array $price, bool $hold): SpaceBooking
    {
        return $this->availability->exclusively(function () use ($space, $start, $end, $guest, $price, $hold): SpaceBooking {
            if (! $this->availability->spaceIsFree($space, $start, $end)) {
                throw ValidationException::withMessages(['starts_on' => 'That date has just been taken. Please try another date.']);
            }

            return SpaceBooking::create([
                ...$guest, ...$this->priceColumns($price), ...$this->holdColumns($hold),
                'reference' => self::reference('TN'), 'space_id' => $space->id, 'starts_on' => $start, 'ends_on' => $end,
            ]);
        });
    }

    private function priceColumns(array $price): array
    {
        return array_intersect_key($price, array_flip(['lines', 'subtotal_kobo', 'discount_kobo', 'discount_label', 'total_kobo']));
    }

    private function holdColumns(bool $hold): array
    {
        return $hold
            ? ['status' => 'pending_payment', 'hold_expires_at' => now()->addMinutes(max(5, Setting::int('hold_minutes')))]
            : ['status' => 'pending', 'hold_expires_at' => null];
    }

    /** Confirm if the dates are still free. Throws when they are not. */
    public function confirm(RoomBooking|SpaceBooking $booking, bool $notify = true): void
    {
        $changed = $this->availability->exclusively(function () use ($booking): bool {
            $booking->refresh();

            if ($booking->status === 'confirmed') {
                return false;
            }

            [$start, $end] = [$booking->starts_on->toDateString(), $booking->ends_on->toDateString()];
            $taken = ValidationException::withMessages(['starts_on' => 'Those dates are already taken by another booking.']);

            if ($booking instanceof RoomBooking) {
                $free = $this->availability->freeRoomIds($booking->roomType, $start, $end, $booking->id);
                $free !== [] || throw $taken;
                // Keep the unit staff chose when it is free, otherwise use another.
                $booking->room_id = in_array($booking->room_id, $free, true) ? $booking->room_id : $free[0];
            } else {
                $this->availability->spaceIsFree($booking->space, $start, $end, $booking->id) || throw $taken;
            }

            $booking->fill(['status' => 'confirmed', 'hold_expires_at' => null, 'rejection_reason' => null])->save();

            return true;
        });

        if ($changed && $notify) {
            Staff::mail($booking->guest_email, new Notice(
                title: 'Your booking is confirmed',
                intro: "Hello {$booking->guest_name}, your booking at Oceanova is confirmed. We look forward to seeing you.",
                rows: $this->rows($booking),
                buttonText: 'View your booking',
                buttonUrl: self::bookingUrl($booking),
            ));
        }
    }

    public function decline(RoomBooking|SpaceBooking $booking, string $reason, string $status = 'rejected'): void
    {
        $booking->update(['status' => $status, 'rejection_reason' => $reason, 'hold_expires_at' => null]);

        Staff::mail($booking->guest_email, new Notice(
            title: $status === 'cancelled' ? 'Your booking has been cancelled' : 'About your booking request',
            intro: $status === 'cancelled'
                ? "Hello {$booking->guest_name}, your booking has been cancelled."
                : "Hello {$booking->guest_name}, we are sorry that we cannot take this booking.",
            rows: ['Reason' => $reason, ...$this->rows($booking)],
            outro: 'Reply to this email or message us on WhatsApp and we will help you find another date.',
            replyToEmail: config('oceanova.email'),
        ));
    }

    /** Tell staff and guest about a request that staff must answer. */
    public function announceRequest(RoomBooking|SpaceBooking $booking): void
    {
        $this->tellStaff('New booking request '.$booking->reference, 'A guest is waiting for an answer.', $this->rows($booking));
        Staff::mail($booking->guest_email, new Notice(
            title: 'We have your booking request',
            intro: "Hello {$booking->guest_name}, thank you. We will check your dates and contact you. Your booking is not confirmed yet.",
            rows: $this->rows($booking),
        ));
    }

    /** A verified payment. Called once for each successful payment. */
    public function paid(Payment $payment): void
    {
        $item = $payment->payable;

        try {
            match (true) {
                $item instanceof RoomBooking, $item instanceof SpaceBooking => $this->bookingPaid($item),
                $item instanceof Quote => $this->quotePaid($item),
                $item instanceof Membership => $this->activateMembership($item, $payment),
                default => throw new \RuntimeException('Nothing is linked to this payment.'),
            };
        } catch (\Throwable $e) {
            Log::critical('A payment was received but the booking was not completed.', ['reference' => $payment->reference, 'reason' => $e->getMessage()]);
            $payment->update(['note' => 'Paid, but the booking needs staff']);
            $this->tellStaff('ACTION NEEDED: paid but not confirmed', 'The money was received, but the booking could not be completed. Please contact the guest.', [
                'Payment' => $payment->reference, 'Amount' => Money::naira($payment->amount_kobo), 'For' => $item?->paymentLabel(),
                'Guest' => $item?->payerName(), 'Email' => $item?->payerEmail(), 'Problem' => $e instanceof ValidationException ? $e->getMessage() : 'Unexpected error',
            ]);
        }

        $payment->update(['handled_at' => now()]);
    }

    public function paymentNeedsReview(Payment $payment): void
    {
        $item = $payment->payable;

        if ($item instanceof RoomBooking || $item instanceof SpaceBooking) {
            $item->update(['status' => 'review', 'payment_status' => 'review', 'hold_expires_at' => null]);
        } elseif ($item instanceof Quote) {
            $item->update(['status' => 'review']);
        }

        $this->tellStaff('ACTION NEEDED: payment does not match', 'The payment provider reported something different from what we expected. Nothing was confirmed.', [
            'Payment' => $payment->reference, 'Expected' => Money::naira($payment->amount_kobo), 'Details' => $payment->note,
            'Guest' => $item?->payerName(), 'Email' => $item?->payerEmail(),
        ]);
    }

    private function bookingPaid(RoomBooking|SpaceBooking $booking): void
    {
        $booking->update(['payment_status' => 'paid']);

        try {
            $this->confirm($booking);
        } catch (ValidationException $e) {
            // The hold ran out and someone else got the dates first.
            $booking->update(['status' => 'review', 'hold_expires_at' => null]);

            throw $e;
        }

        $this->tellStaff('New paid booking '.$booking->reference, 'This booking is paid and confirmed.', $this->rows($booking));
    }

    /** Hold every room and the tent in a quote while the group pays. */
    public function holdQuote(Quote $quote): void
    {
        $this->availability->exclusively(function () use ($quote): void {
            foreach ([$quote->roomBookings(), $quote->spaceBookings()] as $old) {
                $old->where('status', 'pending_payment')->update(['status' => 'expired', 'hold_expires_at' => null]);
            }
            $this->reserveQuote($quote);
        });
    }

    private function reserveQuote(Quote $quote): void
    {
        // Rooms are free again on the departure day; the tent is used that day too.
        [$start, $end] = [$quote->starts_on->toDateString(), $quote->ends_on->toDateString()];
        $tentEnd = $quote->ends_on->copy()->addDay()->toDateString();
        $enquiry = $quote->enquiry;
        $common = ['guest_name' => $enquiry->contact_name, 'guest_email' => $enquiry->email, 'guest_phone' => $enquiry->phone,
            'quote_id' => $quote->id, 'source' => 'group', 'starts_on' => $start, ...$this->holdColumns(true)];

        foreach ($quote->rooms ?? [] as $wanted) {
            $end > $start || throw ValidationException::withMessages(['quote' => 'Rooms need at least one night.']);
            $type = RoomType::query()->findOrFail($wanted['room_type_id']);
            $free = $this->availability->freeRoomIds($type, $start, $end);

            if (count($free) < (int) $wanted['quantity']) {
                throw ValidationException::withMessages(['quote' => "Only ".count($free)." of {$wanted['quantity']} × {$type->name} are free on those dates."]);
            }
            foreach (array_slice($free, 0, (int) $wanted['quantity']) as $roomId) {
                RoomBooking::create([...$common, 'reference' => self::reference('RM'), 'room_type_id' => $type->id, 'room_id' => $roomId, 'ends_on' => $end, 'guests' => $enquiry->people_per_room ?: 1]);
            }
        }

        if ($quote->space) {
            $this->availability->spaceIsFree($quote->space, $start, $tentEnd)
                || throw ValidationException::withMessages(['quote' => "{$quote->space->name} is no longer free on those dates."]);
            SpaceBooking::create([...$common, 'reference' => self::reference('TN'), 'space_id' => $quote->space_id, 'ends_on' => $tentEnd, 'guests' => $enquiry->people, 'event_type' => $enquiry->event_type]);
        }
    }

    private function quotePaid(Quote $quote): void
    {
        $quote->update(['status' => 'review']); // Paid; becomes "paid" once everything is confirmed.

        $this->availability->exclusively(function () use ($quote): void {
            $held = fn () => $quote->roomBookings()->where('status', 'pending_payment')->get()
                ->concat($quote->spaceBookings()->where('status', 'pending_payment')->get());

            // The hold may have run out while a bank transfer was clearing.
            if ($held()->isEmpty() || $held()->contains(fn ($b): bool => $b->hold_expires_at?->isPast() ?? true)) {
                foreach ($held() as $old) {
                    $old->update(['status' => 'expired', 'hold_expires_at' => null]);
                }
                $this->reserveQuote($quote);
            }

            foreach ($held() as $booking) {
                $booking->update(['status' => 'confirmed', 'payment_status' => 'paid', 'hold_expires_at' => null]);
            }

            $quote->update(['status' => 'paid']);
            $quote->enquiry->update(['status' => 'booked']);
        });

        $rows = ['Quote' => $quote->reference, 'Dates' => $this->dates($quote->starts_on, $quote->ends_on), 'People' => $quote->enquiry->people, 'Paid' => Money::naira($quote->total_kobo)];
        Staff::mail($quote->enquiry->email, new Notice(
            title: 'Your group booking is confirmed',
            intro: "Hello {$quote->enquiry->contact_name}, your payment has reached us and your group booking is confirmed.",
            rows: $rows, buttonText: 'View your booking', buttonUrl: self::quoteUrl($quote),
        ));
        $this->tellStaff('Group booking paid '.$quote->reference, 'This quote is paid. The rooms and tent are confirmed.', ['Contact' => $quote->enquiry->contact_name, ...$rows]);
    }

    public function sendQuote(Quote $quote): void
    {
        $quote->update(['status' => 'sent', 'sent_at' => now()]);
        $quote->enquiry->update(['status' => 'quoted']);

        Staff::mail($quote->enquiry->email, new Notice(
            title: 'Your Oceanova quote '.$quote->reference,
            intro: $quote->message ?: "Hello {$quote->enquiry->contact_name}, here is the price for your group.",
            rows: ['Dates' => $this->dates($quote->starts_on, $quote->ends_on), 'People' => $quote->enquiry->people,
                'Total' => Money::naira($quote->total_kobo), 'Valid until' => $quote->valid_until->format('j M Y')],
            buttonText: 'View and pay', buttonUrl: self::quoteUrl($quote),
            outro: 'Your dates are kept once full payment is received.',
        ));
    }

    /** First payment, a renewal, or staff switching a membership on by hand. */
    public function activateMembership(Membership $membership, ?Payment $payment = null): void
    {
        $membership->loadMissing('plan');
        $today = Carbon::parse(LagosClock::today());
        $renewing = $membership->isValid();
        // Renewing early adds the new period after the current one.
        $from = $renewing ? $membership->ends_on->copy()->addDay() : $today;

        // Saved together, so a repeat run can never add the period twice.
        DB::transaction(function () use ($membership, $payment, $renewing, $today, $from): void {
            $membership->update([
                'status' => 'active',
                'starts_on' => $renewing ? $membership->starts_on : $today,
                'ends_on' => $from->copy()->addDays($membership->plan->valid_days - 1),
            ]);
            $payment?->update(['handled_at' => now()]);
        });

        $rows = ['Member number' => $membership->number, 'Membership' => $membership->plan->name, 'Valid until' => $membership->ends_on->format('j M Y'), 'Visits' => $membership->plan->visitsText()];
        Staff::mail($membership->email, new Notice(
            title: $renewing ? 'Your membership is renewed' : 'Welcome to Oceanova membership',
            intro: "Hello {$membership->name}, your membership is active.".($membership->card_uid ? '' : ' Collect your entrance card at the front desk.'),
            rows: $rows, buttonText: 'View your membership', buttonUrl: self::membershipUrl($membership),
            outro: 'Use your member number and this email address when you book online to get your discount.',
        ));
        $this->tellStaff($renewing ? 'Membership renewed' : 'New member', $membership->card_uid ? 'The entrance card keeps working.' : 'Please link an entrance card when they arrive.', ['Name' => $membership->name, ...$rows]);
    }

    /** Free dates that guests left at checkout. */
    public function expireHolds(): int
    {
        $count = 0;
        foreach ([RoomBooking::class, SpaceBooking::class] as $model) {
            $count += $model::query()->where('status', 'pending_payment')->where('hold_expires_at', '<=', now())
                ->update(['status' => 'expired', 'hold_expires_at' => null]);
        }

        return $count;
    }

    public function announceEnquiry(GroupEnquiry $enquiry): void
    {
        $rows = ['Reference' => $enquiry->reference, 'Event' => GroupEnquiry::EVENT_TYPES[$enquiry->event_type] ?? $enquiry->event_type,
            'Dates' => $this->dates($enquiry->starts_on, $enquiry->ends_on), 'People' => $enquiry->people, 'Tent' => $enquiry->space?->name, 'Food' => $enquiry->foodPackage?->name];

        $this->tellStaff('New group enquiry '.$enquiry->reference, 'A group is waiting for a quote.', ['Contact' => $enquiry->contact_name, 'Phone' => $enquiry->phone, 'Organisation' => $enquiry->organisation, ...$rows]);
        Staff::mail($enquiry->email, new Notice(
            title: 'We have your group request',
            intro: "Hello {$enquiry->contact_name}, thank you. We will reply with a quote.",
            rows: $rows,
        ));
    }

    public function tellStaff(string $title, string $intro, array $rows = []): void
    {
        Staff::mail(config('oceanova.staff_emails'), new Notice($title, $intro, $rows, 'Open the admin', url('/admin')));
    }

    public static function bookingUrl(RoomBooking|SpaceBooking $booking): string
    {
        return URL::signedRoute('booking.show', ['type' => $booking instanceof RoomBooking ? 'room' : 'tent', 'id' => $booking->id]);
    }

    public static function quoteUrl(Quote $quote): string
    {
        return URL::signedRoute('quote.show', ['quote' => $quote->id]);
    }

    public static function membershipUrl(Membership $membership): string
    {
        return URL::signedRoute('membership.show', ['membership' => $membership->id]);
    }

    private function dates($start, $end): string
    {
        return $start->isSameDay($end) ? $start->format('j M Y') : $start->format('j M Y').' to '.$end->format('j M Y');
    }

    private function rows(RoomBooking|SpaceBooking $booking): array
    {
        $room = $booking instanceof RoomBooking;

        return [
            'Reference' => $booking->reference,
            $room ? 'Room' : 'Tent' => $booking->itemName(),
            $room ? 'Check in' : 'First day' => $booking->starts_on->format('D j M Y'),
            $room ? 'Check out' : 'Last day' => ($room ? $booking->ends_on : $booking->ends_on->copy()->subDay())->format('D j M Y'),
            'Guests' => $booking->guests,
            'Total' => $booking->total_kobo ? Money::naira($booking->total_kobo) : null,
            'Name' => $booking->guest_name,
            'Phone' => $booking->guest_phone,
        ];
    }
}
