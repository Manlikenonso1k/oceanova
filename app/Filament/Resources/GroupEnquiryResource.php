<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\Fields;
use App\Filament\Concerns\GatedByRole;
use App\Filament\Resources\GroupEnquiryResource\Pages;
use App\Models\RoomType;
use App\Services\BookingWorkflowService;
use App\Models\Quote;
use App\Support\LagosClock;
use App\Support\Money;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use App\Models\GroupEnquiry;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GroupEnquiryResource extends Resource
{
    use GatedByRole;

    protected static ?string $model = GroupEnquiry::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Reservations';

    protected static ?string $navigationLabel = 'Group enquiries';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'group enquiry';

    protected static ?string $pluralModelLabel = 'group enquiries';

    protected static function viewers(): array
    {
        return Staff::RESERVATIONS;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        return ((string) GroupEnquiry::query()->where('status', 'new')->count()) ?: null;
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->columns(3)->schema([
            TextEntry::make('contact_name'), TextEntry::make('email')->copyable(), TextEntry::make('phone')->copyable(),
            TextEntry::make('organisation')->placeholder('None'),
            TextEntry::make('event_type')->formatStateUsing(fn (string $state) => GroupEnquiry::EVENT_TYPES[$state] ?? $state),
            TextEntry::make('people'),
            TextEntry::make('starts_on')->date('D j M Y'), TextEntry::make('ends_on')->date('D j M Y'), TextEntry::make('people_per_room')->placeholder('Not said'),
            TextEntry::make('wanted')->label('Rooms')->getStateUsing(fn (GroupEnquiry $record): string => self::roomText($record->rooms) ?: 'None'),
            TextEntry::make('space.name')->label('Tent')->placeholder('None'), TextEntry::make('foodPackage.name')->label('Food')->placeholder('None'),
            TextEntry::make('allergies')->placeholder('None')->columnSpanFull(), TextEntry::make('notes')->placeholder('None')->columnSpanFull(),
        ]);
    }

    public static function roomText(?array $rooms): string
    {
        $names = RoomType::query()->pluck('name', 'id');

        return collect($rooms)->map(fn (array $r): string => $r['quantity'].' × '.($names[$r['room_type_id']] ?? 'Room'))->implode(', ');
    }

    /** A first price from the price list. Staff can change every line before sending. */
    public static function startQuote(GroupEnquiry $enquiry): Quote
    {
        $nights = max(1, (int) $enquiry->starts_on->diffInDays($enquiry->ends_on));
        $days = (int) $enquiry->starts_on->diffInDays($enquiry->ends_on) + 1;
        $lines = [];

        foreach ($enquiry->rooms ?? [] as $wanted) {
            if ($type = RoomType::query()->find($wanted['room_type_id'])) {
                $lines[] = ['label' => "{$type->name}, {$wanted['quantity']} for {$nights} night(s)", 'quantity' => $wanted['quantity'] * $nights, 'unit_kobo' => (int) $type->price_kobo];
            }
        }
        if ($enquiry->space) {
            $lines[] = ['label' => $enquiry->space->name, 'quantity' => $days, 'unit_kobo' => (int) $enquiry->space->price_kobo];
        }
        if ($enquiry->foodPackage) {
            $lines[] = ['label' => $enquiry->foodPackage->name.' food package', 'quantity' => $enquiry->people * $days, 'unit_kobo' => $enquiry->foodPackage->price_kobo];
        }

        return $enquiry->quotes()->create([
            'reference' => BookingWorkflowService::reference('QT'), 'starts_on' => $enquiry->starts_on, 'ends_on' => $enquiry->ends_on, 'rooms' => $enquiry->rooms,
            'space_id' => $enquiry->space_id, 'lines' => $lines, 'valid_until' => LagosClock::now()->addDays(7)->toDateString(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            Tables\Columns\TextColumn::make('reference')->searchable(),
            Tables\Columns\TextColumn::make('contact_name')->label('Contact')->searchable()->description(fn (GroupEnquiry $record): ?string => $record->organisation),
            Tables\Columns\TextColumn::make('event_type')->formatStateUsing(fn (string $state) => GroupEnquiry::EVENT_TYPES[$state] ?? $state),
            Tables\Columns\TextColumn::make('people')->numeric(),
            Tables\Columns\TextColumn::make('starts_on')->label('From')->date('j M Y')->sortable(),
            Tables\Columns\TextColumn::make('ends_on')->label('To')->date('j M Y'),
            Fields::bookingStatus(GroupEnquiry::STATUSES),
        ])->filters([Tables\Filters\SelectFilter::make('status')->options(GroupEnquiry::STATUSES)])->actions([
            Tables\Actions\ViewAction::make(),
            Tables\Actions\Action::make('quote')->label('Make a quote')->icon('heroicon-o-document-currency-dollar')
                ->visible(fn (GroupEnquiry $record): bool => in_array($record->status, ['new', 'quoted'], true))
                ->action(function (GroupEnquiry $record) {
                    $quote = self::startQuote($record);
                    \Filament\Notifications\Notification::make()->success()->title("Draft {$quote->reference} is ready, ".Money::naira($quote->total_kobo).'. Check it, then send it.')->send();

                    return redirect(QuoteResource::getUrl());
                }),
            Tables\Actions\Action::make('close')->color('gray')->requiresConfirmation()->visible(fn (GroupEnquiry $record): bool => in_array($record->status, ['new', 'quoted'], true))
                ->action(fn (GroupEnquiry $record) => $record->update(['status' => 'closed'])),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Manage::route('/')];
    }
}
