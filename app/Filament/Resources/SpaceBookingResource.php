<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\Fields;
use App\Filament\Concerns\GatedByRole;
use App\Filament\Resources\SpaceBookingResource\Pages;
use App\Filament\Concerns\BookingActions;
use App\Models\FoodPackage;
use App\Models\GroupEnquiry;
use App\Models\Membership;
use App\Models\Space;
use App\Services\BookingWorkflowService;
use App\Services\PricingService;
use Illuminate\Support\Carbon;
use App\Models\SpaceBooking;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SpaceBookingResource extends Resource
{
    use GatedByRole;

    protected static ?string $model = SpaceBooking::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Reservations';

    protected static ?string $navigationLabel = 'Tent bookings';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'tent booking';

    protected static function viewers(): array
    {
        return Staff::RESERVATIONS;
    }

    public static function getNavigationBadge(): ?string
    {
        return ((string) SpaceBooking::query()->whereIn('status', ['pending', 'review'])->count()) ?: null;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('space_id')->label('Tent')->options(fn () => Space::query()->orderBy('sort_order')->pluck('name', 'id'))->required()->visibleOn('create'),
            Forms\Components\DatePicker::make('starts_on')->label('First day')->required()->visibleOn('create'),
            Forms\Components\DatePicker::make('last_day')->label('Last day')->required()->afterOrEqual('starts_on')->visibleOn('create'),
            Forms\Components\Select::make('event_type')->options(GroupEnquiry::EVENT_TYPES)->required(),
            Forms\Components\Select::make('food_package_id')->label('Food package')->options(fn () => FoodPackage::query()->onSale()->pluck('name', 'id'))->visibleOn('create'),
            ...BookingActions::guestFields(),
        ])->columns(2);
    }

    /** Phone and walk-in bookings follow the same rules as the website. */
    public static function createFromAdmin(array $data): SpaceBooking
    {
        return BookingActions::guard(function () use ($data): SpaceBooking {
            $space = Space::query()->findOrFail($data['space_id']);
            $food = FoodPackage::query()->find($data['food_package_id'] ?? null);
            $member = Membership::findValid($data['member_number'] ?? null);
            [$start, $end] = [substr($data['starts_on'], 0, 10), Carbon::parse($data['last_day'])->addDay()->toDateString()];

            return app(BookingWorkflowService::class)->requestSpace($space, $start, $end, [
                ...collect($data)->only(['guest_name', 'guest_phone', 'guest_email', 'guests', 'notes', 'staff_remark', 'event_type', 'food_package_id'])->all(),
                'membership_id' => $member?->id, 'source' => 'front_desk',
            ], app(PricingService::class)->space($space, $start, $end, $food, (int) $data['guests'], $member), hold: false);
        });
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            Tables\Columns\TextColumn::make('reference')->searchable()->copyable(),
            Tables\Columns\TextColumn::make('guest_name')->label('Guest')->searchable()->description(fn (SpaceBooking $record): ?string => $record->guest_phone),
            Tables\Columns\TextColumn::make('space.name')->label('Tent')->description(fn (SpaceBooking $record): string => (GroupEnquiry::EVENT_TYPES[$record->event_type] ?? 'Event').", {$record->guests} people"),
            Tables\Columns\TextColumn::make('starts_on')->label('First day')->date('D j M Y')->sortable(),
            Tables\Columns\TextColumn::make('ends_on')->label('Last day')->formatStateUsing(fn (SpaceBooking $record): string => $record->ends_on->copy()->subDay()->format('D j M Y')),
            Fields::bookingStatus(SpaceBooking::statuses()),
            Tables\Columns\TextColumn::make('payment_status')->label('Payment')->badge()->color(fn (string $state) => $state === 'paid' ? 'success' : 'gray'),
            Fields::moneyColumn('total_kobo', 'Total')->description(fn (SpaceBooking $record): ?string => $record->quote_id ? 'In a group quote' : $record->discount_label),
        ])->filters(BookingActions::filters(SpaceBooking::class))->actions(BookingActions::make());
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Manage::route('/')];
    }
}
