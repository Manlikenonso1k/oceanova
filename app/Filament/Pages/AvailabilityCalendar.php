<?php

namespace App\Filament\Pages;

use App\Models\RoomType;
use App\Models\Space;
use App\Services\AvailabilityService;
use App\Support\LagosClock;
use App\Support\Staff;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;

/** What is free, day by day. It uses the same rules as the website. */
class AvailabilityCalendar extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-table-cells';

    protected static ?string $navigationGroup = 'Reservations';

    protected static ?string $title = 'What is free';

    protected static ?int $navigationSort = 0;

    protected static string $view = 'filament.pages.availability-calendar';

    public const DAYS = 14;

    public string $from = '';

    public static function canAccess(array $parameters = []): bool
    {
        return Staff::is(Staff::RESERVATIONS);
    }

    public function mount(): void
    {
        $this->from = LagosClock::today();
    }

    public function move(int $days): void
    {
        $this->from = $this->start()->addDays(max(-60, min(60, $days)))->toDateString();
    }

    private function start(): Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m-d', $this->from)->startOfDay();
        } catch (\Throwable) {
            return Carbon::parse(LagosClock::today());
        }
    }

    protected function getViewData(): array
    {
        $service = app(AvailabilityService::class);
        $from = $this->start()->toDateString();

        return [
            'days' => collect(range(0, self::DAYS - 1))->map(fn (int $i): Carbon => $this->start()->addDays($i)),
            'rows' => [
                ...RoomType::query()->onSale()->get()->map(fn (RoomType $t): array => ['name' => $t->name, 'free' => $service->roomCalendar($t, $from, self::DAYS), 'room' => true])->all(),
                ...Space::query()->onSale()->get()->map(fn (Space $s): array => ['name' => $s->name, 'free' => $service->spaceCalendar($s, $from, self::DAYS), 'room' => false])->all(),
            ],
        ];
    }
}
