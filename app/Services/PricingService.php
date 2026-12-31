<?php

namespace App\Services;

use App\Models\FoodPackage;
use App\Models\Membership;
use App\Models\Promotion;
use App\Models\RoomType;
use App\Models\Setting;
use App\Models\Space;
use App\Support\Money;
use Illuminate\Support\Carbon;

/**
 * The only place that works out a price. Discounts never add up: each line
 * gets the single best one the guest qualifies for.
 */
class PricingService
{
    public function room(RoomType $type, string $start, string $end, ?Membership $member = null, ?string $code = null): array
    {
        $nights = max(1, (int) Carbon::parse($start)->diffInDays(Carbon::parse($end)));

        return $this->total([
            $this->line('rooms', $type->name, $nights, 'night', (int) $type->price_kobo),
        ], $start, $member, $code);
    }

    public function space(Space $space, string $start, string $end, ?FoodPackage $food = null, int $people = 0, ?Membership $member = null, ?string $code = null): array
    {
        $days = max(1, (int) Carbon::parse($start)->diffInDays(Carbon::parse($end)));
        $lines = [$this->line('tents', $space->name, $days, 'day', (int) $space->price_kobo)];

        if ($food && $people > 0) {
            $lines[] = $this->line('food', $food->name.' food package', $people * $days, 'meal', $food->price_kobo);
        }

        return $this->total($lines, $start, $member, $code);
    }

    private function line(string $area, string $label, int $quantity, string $unit, int $unitKobo): array
    {
        return ['area' => $area, 'label' => $label, 'quantity' => $quantity, 'unit' => $unit, 'unit_kobo' => $unitKobo, 'total_kobo' => $quantity * $unitKobo];
    }

    /** @return array{lines: list<array>, subtotal_kobo: int, discount_kobo: int, discount_label: ?string, service_kobo: int, total_kobo: int} */
    private function total(array $lines, string $start, ?Membership $member, ?string $code): array
    {
        $labels = [];
        $discount = 0;
        $serviceBase = 0;

        foreach ($lines as &$line) {
            [$percent, $label] = $this->bestDiscount($line['area'], $start, $member, $code);
            $line['discount_percent'] = $percent;
            $line['discount_kobo'] = Money::percentOf($line['total_kobo'], $percent);
            $discount += $line['discount_kobo'];

            if ($percent > 0) {
                $labels[] = $label;
            }
            if ($line['area'] === 'food') {
                $serviceBase += $line['total_kobo'] - $line['discount_kobo'];
            }
        }
        unset($line);

        $service = Money::percentOf($serviceBase, Setting::int('service_charge_percent'));
        if ($service > 0) {
            $lines[] = ['area' => 'service', 'label' => 'Service charge', 'quantity' => 1, 'unit' => '', 'unit_kobo' => $service, 'total_kobo' => $service, 'discount_percent' => 0, 'discount_kobo' => 0];
        }

        $subtotal = array_sum(array_column($lines, 'total_kobo'));

        return [
            'lines' => $lines,
            'subtotal_kobo' => $subtotal,
            'discount_kobo' => $discount,
            'discount_label' => $labels ? implode(', ', array_unique($labels)) : null,
            'service_kobo' => $service,
            'total_kobo' => $subtotal - $discount,
        ];
    }

    /** @return array{0: int, 1: ?string} */
    private function bestDiscount(string $area, string $start, ?Membership $member, ?string $code): array
    {
        $best = [0, null];

        if ($member?->isValid()) {
            $percent = (int) match ($area) {
                'rooms' => $member->plan->room_discount,
                'tents' => $member->plan->tent_discount,
                'food' => $member->plan->food_discount,
                default => 0,
            };
            $best = [$percent, "{$member->plan->name} member, {$percent}% off"];
        }

        foreach ($this->promotions($code) as $promotion) {
            if ($promotion->percent > $best[0] && $promotion->covers($area, $start)) {
                $best = [$promotion->percent, "{$promotion->name}, {$promotion->percent}% off"];
            }
        }

        return $best;
    }

    /** Offers without a code apply by themselves; the others need the code. */
    private function promotions(?string $code)
    {
        return Promotion::query()->running()
            ->where(fn ($q) => $q->whereNull('code')->when(filled($code), fn ($q) => $q->orWhere('code', strtoupper(trim((string) $code)))))
            ->get();
    }
}
