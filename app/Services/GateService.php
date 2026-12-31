<?php

namespace App\Services;

use App\Models\GateDevice;
use App\Models\Membership;
use App\Models\MembershipVisit;
use App\Models\RoomBooking;
use App\Models\Setting;
use App\Support\LagosClock;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/** Decides who may come in when a card is tapped or a number is typed. */
class GateService
{
    /**
     * @param  string  $code  card id, member number, or a room booking reference
     * @param  string  $kind  entrance or swim
     */
    public function scan(string $code, string $kind = 'entrance', ?GateDevice $device = null, ?int $userId = null): array
    {
        $code = trim($code);

        if (preg_match('/^RM-/i', $code)) {
            return $this->roomGuest(strtoupper($code), $kind);
        }

        return DB::transaction(function () use ($code, $kind, $device, $userId): array {
            $member = Membership::query()->with('plan')
                ->where(fn ($q) => $q->where('number', strtoupper($code))->orWhere('card_uid', Membership::normaliseCard($code) ?? '-'))
                ->lockForUpdate()->first();

            $today = LagosClock::today();
            $reason = $this->refusal($member, $today);
            $inToday = $member?->visits()->where('kind', 'entrance')->where('allowed', true)->whereDate('visited_on', $today)->exists() ?? false;

            // Coming back in on the same day does not use another visit.
            if ($reason === null && $kind === 'entrance' && ! $inToday && $member->visitsLeft() === 0) {
                $reason = 'All visits for this month are used';
            }

            // A second tap on the same day is let in but not counted again.
            if (! ($reason === null && $kind === 'entrance' && $inToday)) {
                MembershipVisit::create(['membership_id' => $member?->id, 'gate_device_id' => $device?->id, 'user_id' => $userId,
                    'kind' => $kind, 'allowed' => $reason === null, 'reason' => $reason, 'visited_on' => $today]);
            }

            return [
                'allowed' => $reason === null,
                'message' => $reason ?? ($kind === 'swim' ? $this->swimMessage($member) : ($inToday ? 'Welcome back' : 'Welcome')),
                'type' => 'member',
                'name' => $member?->name,
                'number' => $member?->number,
                'plan' => $member?->plan->name,
                'valid_until' => $member?->ends_on?->toDateString(),
                'visits_left' => $member?->visitsLeft(),
                'unlimited' => $member ? $member->plan->monthly_visits === null : null,
                'food_discount' => $reason === null ? $member->plan->food_discount : 0,
                'swim_due_kobo' => $reason === null ? $this->swimDue($member) : null,
            ];
        });
    }

    private function refusal(?Membership $member, string $today): ?string
    {
        return match (true) {
            ! $member => 'Card not recognised',
            $member->status === 'suspended' => 'Membership is suspended',
            $member->status !== 'active' || ! $member->starts_on || ! $member->ends_on => 'Membership is not paid for',
            $member->starts_on->toDateString() > $today => 'Membership has not started',
            $member->ends_on->toDateString() < $today => 'Membership ended on '.$member->ends_on->format('j M Y'),
            default => null,
        };
    }

    /** Null when the owner has not set a swimming price yet. */
    private function swimDue(Membership $member): ?int
    {
        if ($member->plan->swim_discount === 100) {
            return 0;
        }

        $fee = Setting::get('swim_fee_kobo');

        return $fee === null ? null : (int) $fee - Money::percentOf((int) $fee, $member->plan->swim_discount);
    }

    private function swimMessage(Membership $member): string
    {
        $due = $this->swimDue($member);

        return match (true) {
            $due === 0 => 'Swimming is free',
            $due === null => 'May swim. Ask the front desk for the price',
            default => 'May swim. Collect '.Money::naira($due),
        };
    }

    /** Guests staying in a room may come in and swim. */
    private function roomGuest(string $reference, string $kind): array
    {
        $today = LagosClock::today();
        $booking = RoomBooking::query()->with('roomType')->where('reference', $reference)->where('status', 'confirmed')
            ->whereDate('starts_on', '<=', $today)->whereDate('ends_on', '>=', $today)->first();

        return [
            'allowed' => (bool) $booking,
            'message' => $booking ? ($kind === 'swim' ? 'House guest. May swim' : 'Welcome, house guest') : 'No stay found for today',
            'type' => 'guest',
            'name' => $booking?->guest_name,
            'number' => $booking?->reference,
            'plan' => $booking?->roomType->name,
            'valid_until' => $booking?->ends_on->toDateString(),
        ];
    }
}
