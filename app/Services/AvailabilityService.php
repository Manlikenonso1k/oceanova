<?php

namespace App\Services;

use App\Models\RoomBooking;
use App\Models\RoomType;
use App\Models\Setting;
use App\Models\Space;
use App\Models\SpaceBooking;
use Closure;
use Illuminate\Support\Facades\DB;

/** The only place that decides whether a room or a tent is free. */
class AvailabilityService
{
    /**
     * Run a check-then-save step on its own. The row lock makes two guests
     * going for the last room take turns, so only one of them gets it.
     */
    public function exclusively(Closure $work): mixed
    {
        Setting::query()->firstOrCreate(['key' => 'booking_lock'], ['value' => '1']);

        return DB::transaction(function () use ($work) {
            Setting::query()->where('key', 'booking_lock')->lockForUpdate()->first();

            return $work();
        }, 3);
    }

    /** @return list<int> */
    public function freeRoomIds(RoomType $type, string $start, string $end, ?int $exceptBookingId = null): array
    {
        $taken = RoomBooking::query()->blocking($start, $end)
            ->where('room_type_id', $type->id)
            ->when($exceptBookingId, fn ($q) => $q->whereKeyNot($exceptBookingId))
            ->get(['id', 'room_id']);

        $free = $type->rooms()->where('is_active', true)->whereNotIn('id', $taken->pluck('room_id')->filter())->orderBy('id')->pluck('id');

        // A booking not yet given a unit still uses one up.
        return $free->slice($taken->whereNull('room_id')->count())->values()->all();
    }

    public function spaceIsFree(Space $space, string $start, string $end, ?int $exceptBookingId = null): bool
    {
        $areas = $space->areas()->pluck('space_areas.id');

        return ! SpaceBooking::query()->blocking($start, $end)
            ->when($exceptBookingId, fn ($q) => $q->whereKeyNot($exceptBookingId))
            ->where(fn ($q) => $q->where('space_id', $space->id)
                ->orWhereHas('space.areas', fn ($q) => $q->whereIn('space_areas.id', $areas)))
            ->exists();
    }

    /** @return array<string, int> free units for each day, keyed by date */
    public function roomCalendar(RoomType $type, string $from, int $days): array
    {
        $start = \Illuminate\Support\Carbon::parse($from);
        $units = $type->rooms()->where('is_active', true)->count();
        $bookings = RoomBooking::query()->blocking($from, $start->copy()->addDays($days)->toDateString())
            ->where('room_type_id', $type->id)->get(['starts_on', 'ends_on']);

        return $this->eachDay($start, $days, fn (string $day): int => max(0, $units - $this->countOn($bookings, $day)));
    }

    /** @return array<string, int> 1 when free, 0 when taken */
    public function spaceCalendar(Space $space, string $from, int $days): array
    {
        $start = \Illuminate\Support\Carbon::parse($from);
        $areas = $space->areas()->pluck('space_areas.id');
        $bookings = SpaceBooking::query()->blocking($from, $start->copy()->addDays($days)->toDateString())
            ->where(fn ($q) => $q->where('space_id', $space->id)
                ->orWhereHas('space.areas', fn ($q) => $q->whereIn('space_areas.id', $areas)))
            ->get(['starts_on', 'ends_on']);

        return $this->eachDay($start, $days, fn (string $day): int => $this->countOn($bookings, $day) ? 0 : 1);
    }

    private function eachDay($start, int $days, Closure $value): array
    {
        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i)->toDateString();
            $out[$day] = $value($day);
        }

        return $out;
    }

    private function countOn($bookings, string $day): int
    {
        return $bookings->filter(fn ($b): bool => $b->starts_on->toDateString() <= $day && $b->ends_on->toDateString() > $day)->count();
    }
}
