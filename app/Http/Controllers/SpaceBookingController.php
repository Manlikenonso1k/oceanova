<?php

namespace App\Http\Controllers;

use App\Models\FoodPackage;
use App\Models\GroupEnquiry;
use App\Models\Space;
use App\Services\AvailabilityService;
use App\Services\BookingWorkflowService;
use App\Services\PaymentGatewayService;
use App\Services\PricingService;
use App\Support\LagosClock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SpaceBookingController extends Controller
{
    use TakesBookings;

    public function __construct(private readonly AvailabilityService $availability, private readonly PricingService $pricing) {}

    public function index(PaymentGatewayService $payments)
    {
        return view('tents', ['spaces' => Space::query()->onSale()->get(), 'packages' => FoodPackage::query()->onSale()->get(), 'payOnline' => $payments->isReady()]);
    }

    public function price(Request $request): JsonResponse
    {
        $data = $request->validate([...$this->eventRules(), 'guests' => ['nullable', 'integer', 'min:1', 'max:5000'], 'guest_email' => ['nullable', 'string'],
            'member_number' => ['nullable', 'string', 'max:20'], 'promo_code' => ['nullable', 'string', 'max:40']]);
        [$space, $food, $start, $end] = $this->event($data);

        return response()->json($this->priceJson(
            $this->pricing->space($space, $start, $end, $food, (int) ($data['guests'] ?? 0), $this->member($data), $this->promo($data)),
            $this->availability->spaceIsFree($space, $start, $end),
            $space->price_kobo > 0,
        ));
    }

    public function store(Request $request, BookingWorkflowService $workflow, PaymentGatewayService $payments): RedirectResponse
    {
        $data = $request->validate([...$this->eventRules(), ...$this->guestRules(), 'guests' => ['required', 'integer', 'min:1', 'max:5000'],
            'event_type' => ['required', Rule::in(array_keys(GroupEnquiry::EVENT_TYPES))]]);
        [$space, $food, $start, $end] = $this->event($data);

        if ($space->capacity && $data['guests'] > $space->capacity) {
            throw ValidationException::withMessages(['guests' => "{$space->name} holds up to {$space->capacity} people."]);
        }

        $member = $this->member($data);
        $price = $this->pricing->space($space, $start, $end, $food, $data['guests'], $member, $this->promo($data));

        $booking = $workflow->requestSpace($space, $start, $end, [
            'guest_name' => $data['guest_name'], 'guest_email' => $data['guest_email'], 'guest_phone' => $data['guest_phone'], 'guests' => $data['guests'],
            'notes' => $data['notes'] ?? null, 'event_type' => $data['event_type'], 'food_package_id' => $food?->id, 'membership_id' => $member?->id,
        ], $price, hold: $payments->isReady() && $space->price_kobo > 0);

        return $this->checkoutOrRequest($booking, $workflow, $payments);
    }

    private function eventRules(): array
    {
        return [
            'space' => ['required', 'string', 'exists:spaces,slug'],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.LagosClock::today(), 'before:'.LagosClock::now()->addYears(2)->toDateString()],
            'days' => ['nullable', 'integer', 'min:1', 'max:14'],
            'food' => ['nullable', 'string', 'exists:food_packages,slug'],
        ];
    }

    private function event(array $data): array
    {
        return [
            Space::query()->where('is_active', true)->where('slug', $data['space'])->firstOrFail(),
            filled($data['food'] ?? null) ? FoodPackage::query()->where('is_active', true)->where('slug', $data['food'])->firstOrFail() : null,
            $data['starts_on'],
            Carbon::parse($data['starts_on'])->addDays((int) ($data['days'] ?? 1))->toDateString(),
        ];
    }
}
