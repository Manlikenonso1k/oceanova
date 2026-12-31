<?php

namespace App\Http\Controllers;

use App\Models\RoomType;
use App\Models\Setting;
use App\Services\AvailabilityService;
use App\Services\BookingWorkflowService;
use App\Services\PaymentGatewayService;
use App\Services\PricingService;
use App\Support\LagosClock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class RoomBookingController extends Controller
{
    use TakesBookings;

    public function __construct(private readonly AvailabilityService $availability, private readonly PricingService $pricing) {}

    public function index(PaymentGatewayService $payments)
    {
        return view('rooms', ['types' => RoomType::query()->onSale()->withCount(['rooms' => fn ($q) => $q->where('is_active', true)])->get(), 'payOnline' => $payments->isReady()]);
    }

    public function price(Request $request): JsonResponse
    {
        $data = $request->validate([...$this->stayRules(), 'guest_email' => ['nullable', 'string'], 'member_number' => ['nullable', 'string', 'max:20'], 'promo_code' => ['nullable', 'string', 'max:40']]);
        [$type, $start, $end] = $this->stay($data);

        return response()->json($this->priceJson(
            $this->pricing->room($type, $start, $end, $this->member($data), $this->promo($data)),
            $this->availability->freeRoomIds($type, $start, $end) !== [],
            $type->price_kobo > 0,
        ));
    }

    public function store(Request $request, BookingWorkflowService $workflow, PaymentGatewayService $payments): RedirectResponse
    {
        $data = $request->validate([...$this->stayRules(), ...$this->guestRules(), 'guests' => ['required', 'integer', 'min:1', 'max:20']]);
        [$type, $start, $end] = $this->stay($data);

        if ($data['guests'] > $type->capacity) {
            throw ValidationException::withMessages(['guests' => "{$type->name} sleeps up to {$type->capacity}. For more people, use the group form."]);
        }

        $member = $this->member($data);
        $price = $this->pricing->room($type, $start, $end, $member, $this->promo($data));

        $booking = $workflow->requestRoom($type, $start, $end, [
            'guest_name' => $data['guest_name'], 'guest_email' => $data['guest_email'], 'guest_phone' => $data['guest_phone'],
            'guests' => $data['guests'], 'notes' => $data['notes'] ?? null, 'membership_id' => $member?->id,
        ], $price, hold: $payments->isReady() && $price['total_kobo'] > 0);

        return $this->checkoutOrRequest($booking, $workflow, $payments);
    }

    private function stayRules(): array
    {
        return [
            'room' => ['required', 'string', 'exists:room_types,slug'],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.LagosClock::today(), 'before:'.LagosClock::now()->addYears(2)->toDateString()],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after:starts_on'],
        ];
    }

    private function stay(array $data): array
    {
        $type = RoomType::query()->where('is_active', true)->where('slug', $data['room'])->firstOrFail();
        $max = Setting::int('max_nights');

        if (Carbon::parse($data['starts_on'])->diffInDays(Carbon::parse($data['ends_on'])) > $max) {
            throw ValidationException::withMessages(['ends_on' => "Online bookings are for up to {$max} nights. Please contact us for longer stays."]);
        }

        return [$type, $data['starts_on'], $data['ends_on']];
    }
}
