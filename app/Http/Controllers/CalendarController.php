<?php

namespace App\Http\Controllers;

use App\Models\RoomType;
use App\Models\Space;
use App\Services\AvailabilityService;
use App\Support\LagosClock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Free units for each day of one month, for the date picker. */
class CalendarController extends Controller
{
    public function __invoke(Request $request, AvailabilityService $availability, string $type, string $slug): JsonResponse
    {
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $first = Carbon::parse(($data['month'] ?? substr(LagosClock::today(), 0, 7)).'-01');

        abort_if($first->gt(LagosClock::now()->addYears(2)), 422);

        $model = $type === 'room' ? RoomType::class : Space::class;
        $item = $model::query()->where('is_active', true)->where('slug', $slug)->firstOrFail();

        return response()->json([
            'today' => LagosClock::today(),
            'days' => $type === 'room'
                ? $availability->roomCalendar($item, $first->toDateString(), $first->daysInMonth)
                : $availability->spaceCalendar($item, $first->toDateString(), $first->daysInMonth),
        ]);
    }
}
