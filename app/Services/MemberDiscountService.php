<?php

namespace App\Services;

use App\Models\Membership;
use Illuminate\Validation\ValidationException;

/** The member discount on restaurant and bar orders. */
class MemberDiscountService
{
    /**
     * @param  string|null  $code  member number or card id
     * @return array{membership_id: ?int, discount_percent: int, discount_amount: float, total: float, total_price: float}
     */
    public function forOrder(float $total, ?string $code): array
    {
        $member = null;

        if (filled($code)) {
            $member = Membership::query()->with('plan')->where(fn ($q) => $q->where('number', strtoupper(trim($code)))
                ->orWhere('card_uid', Membership::normaliseCard($code) ?? '-'))->first();

            if (! $member?->isValid()) {
                throw ValidationException::withMessages(['data.member_code' => 'No active membership for that number or card.']);
            }
        }

        return $this->apply($total, $member?->id, (int) $member?->plan->food_discount);
    }

    public function apply(float $total, ?int $membershipId, int $percent): array
    {
        $off = round($total * $percent / 100, 2);

        return ['membership_id' => $membershipId, 'discount_percent' => $percent, 'discount_amount' => $off, 'total' => $total - $off, 'total_price' => $total - $off];
    }
}
