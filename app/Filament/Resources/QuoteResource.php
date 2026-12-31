<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\Fields;
use App\Filament\Concerns\GatedByRole;
use App\Filament\Resources\QuoteResource\Pages;
use App\Models\RoomType;
use App\Models\Space;
use App\Services\BookingWorkflowService;
use App\Models\Quote;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class QuoteResource extends Resource
{
    use GatedByRole;

    protected static ?string $model = Quote::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Reservations';

    protected static ?string $navigationLabel = 'Group quotes';

    protected static ?int $navigationSort = 4;

    protected static function viewers(): array
    {
        return Staff::RESERVATIONS;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** A quote the group has already seen cannot change. Withdraw it and make a new one. */
    public static function canEdit($record): bool
    {
        return $record->status === 'draft' && Staff::is(Staff::RESERVATIONS);
    }

    public static function form(Form $form): Form
    {
        return $form->columns(3)->schema([
            Forms\Components\DatePicker::make('starts_on')->label('Arrive')->required(),
            Forms\Components\DatePicker::make('ends_on')->label('Leave')->required()->afterOrEqual('starts_on'),
            Forms\Components\DatePicker::make('valid_until')->label('Price valid until')->required(),
            Forms\Components\Repeater::make('rooms')->label('Rooms to keep')->columnSpan(2)->columns(2)->defaultItems(0)->schema([
                Forms\Components\Select::make('room_type_id')->label('Type')->options(fn () => RoomType::query()->pluck('name', 'id'))->required(),
                Forms\Components\TextInput::make('quantity')->integer()->minValue(1)->required(),
            ]),
            Forms\Components\Select::make('space_id')->label('Tent to keep')->options(fn () => Space::query()->pluck('name', 'id')),
            Forms\Components\Repeater::make('lines')->label('Prices')->columnSpanFull()->columns(4)->required()->minItems(1)->schema([
                Forms\Components\TextInput::make('label')->label('What')->required()->columnSpan(2),
                Forms\Components\TextInput::make('quantity')->integer()->minValue(1)->default(1)->required(),
                Fields::naira('unit_kobo', 'Price for one')->required(),
            ]),
            Fields::naira('discount_kobo', 'Discount')->default(0)->dehydrateStateUsing(fn ($state) => (int) round((float) $state * 100)),
            Forms\Components\Textarea::make('message')->label('Message to the group')->rows(3)->columnSpan(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            Tables\Columns\TextColumn::make('reference')->searchable()->copyable(),
            Tables\Columns\TextColumn::make('enquiry.contact_name')->label('Contact')->searchable(),
            Tables\Columns\TextColumn::make('starts_on')->label('Arrive')->date('j M Y'),
            Tables\Columns\TextColumn::make('ends_on')->label('Leave')->date('j M Y'),
            Fields::moneyColumn('total_kobo', 'Total'),
            Tables\Columns\TextColumn::make('valid_until')->date('j M Y'),
            Fields::bookingStatus(Quote::STATUSES),
        ])->actions([
            Tables\Actions\EditAction::make(),
            Tables\Actions\Action::make('send')->label('Send to the group')->icon('heroicon-o-paper-airplane')->color('success')->requiresConfirmation()
                ->visible(fn (Quote $record): bool => in_array($record->status, ['draft', 'sent'], true) && $record->total_kobo > 0)
                ->action(fn (Quote $record) => app(BookingWorkflowService::class)->sendQuote($record))->successNotificationTitle('Quote sent'),
            Tables\Actions\Action::make('link')->label('Open page')->icon('heroicon-o-arrow-top-right-on-square')->visible(fn (Quote $record): bool => ! in_array($record->status, ['draft', 'cancelled'], true))
                ->url(fn (Quote $record): string => BookingWorkflowService::quoteUrl($record), true),
            Tables\Actions\Action::make('withdraw')->color('danger')->requiresConfirmation()->visible(fn (Quote $record): bool => in_array($record->status, ['draft', 'sent'], true))
                ->action(fn (Quote $record) => $record->update(['status' => 'cancelled'])),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Manage::route('/')];
    }
}
