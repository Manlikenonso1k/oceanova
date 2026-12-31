<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\Fields;
use App\Filament\Concerns\GatedByRole;
use App\Filament\Resources\RoomBookingResource\Pages;
use App\Filament\Concerns\BookingActions;
use App\Models\Membership;
use App\Models\RoomType;
use App\Services\AvailabilityService;
use App\Services\BookingWorkflowService;
use App\Services\PricingService;
use App\Models\RoomBooking;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RoomBookingResource extends Resource
{
    use GatedByRole;

    protected static ?string $model = RoomBooking::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationGroup = 'Reservations';

    protected static ?string $navigationLabel = 'Room bookings';

    protected static ?int $navigationSort = 1;

    protected static function viewers(): array
    {
        return Staff::RESERVATIONS;
    }

    public static function getNavigationBadge(): ?string
    {
        return ((string) RoomBooking::query()->whereIn('status', ['pending', 'review'])->count()) ?: null;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('room_type_id')->label('Room type')->options(fn () => RoomType::query()->orderBy('sort_order')->pluck('name', 'id'))->required()->visibleOn('create'),
            Forms\Components\DatePicker::make('starts_on')->label('Check in')->required()->visibleOn('create'),
            Forms\Components\DatePicker::make('ends_on')->label('Check out')->required()->after('starts_on')->visibleOn('create'),
            Forms\Components\Select::make('room_id')->label('Room')->visibleOn('edit')
                ->options(fn (?RoomBooking $record) => $record ? $record->roomType->rooms()->whereIn('id', [
                    ...app(AvailabilityService::class)->freeRoomIds($record->roomType, $record->starts_on->toDateString(), $record->ends_on->toDateString(), $record->id), $record->room_id,
                ])->pluck('name', 'id') : [])->helperText('Only rooms that are free for these dates.'),
            ...BookingActions::guestFields(),
        ])->columns(2);
    }

    /** Phone and walk-in bookings follow the same rules as the website. */
    public static function createFromAdmin(array $data): RoomBooking
    {
        return BookingActions::guard(function () use ($data): RoomBooking {
            $type = RoomType::query()->findOrFail($data['room_type_id']);
            $member = Membership::findValid($data['member_number'] ?? null);
            [$start, $end] = [substr($data['starts_on'], 0, 10), substr($data['ends_on'], 0, 10)];

            return app(BookingWorkflowService::class)->requestRoom($type, $start, $end, [
                ...collect($data)->only(['guest_name', 'guest_phone', 'guest_email', 'guests', 'notes', 'staff_remark'])->all(),
                'membership_id' => $member?->id, 'source' => 'front_desk',
            ], app(PricingService::class)->room($type, $start, $end, $member), hold: false);
        });
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            Tables\Columns\TextColumn::make('reference')->searchable()->copyable(),
            Tables\Columns\TextColumn::make('guest_name')->label('Guest')->searchable()->description(fn (RoomBooking $record): ?string => $record->guest_phone),
            Tables\Columns\TextColumn::make('roomType.name')->label('Room')->description(fn (RoomBooking $record): ?string => $record->room?->name),
            Tables\Columns\TextColumn::make('starts_on')->label('Check in')->date('D j M Y')->sortable(),
            Tables\Columns\TextColumn::make('ends_on')->label('Check out')->date('D j M Y')->sortable(),
            Fields::bookingStatus(RoomBooking::statuses()),
            Tables\Columns\TextColumn::make('payment_status')->label('Payment')->badge()->color(fn (string $state) => $state === 'paid' ? 'success' : 'gray'),
            Fields::moneyColumn('total_kobo', 'Total')->description(fn (RoomBooking $record): ?string => $record->quote_id ? 'In a group quote' : $record->discount_label),
        ])->filters(BookingActions::filters(RoomBooking::class))->actions(BookingActions::make());
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Manage::route('/')];
    }
}
