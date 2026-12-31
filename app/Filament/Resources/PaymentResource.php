<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\Fields;
use App\Filament\Concerns\GatedByRole;
use App\Filament\Resources\PaymentResource\Pages;
use App\Services\PaymentGatewayService;
use App\Models\Payment;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PaymentResource extends Resource
{
    use GatedByRole;

    protected static ?string $model = Payment::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationGroup = 'Reservations';

    protected static ?string $navigationLabel = 'Payments';

    protected static ?int $navigationSort = 7;

    /** Payments come from the provider only. Nobody can add or change one here. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        return ((string) Payment::query()->where('status', 'review')->count()) ?: null;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            Tables\Columns\TextColumn::make('reference')->searchable()->copyable(),
            Fields::moneyColumn('amount_kobo', 'Amount'),
            Fields::bookingStatus(Payment::STATUSES),
            Tables\Columns\TextColumn::make('payable')->label('For')->getStateUsing(fn (Payment $record): ?string => $record->payable?->paymentLabel()),
            Tables\Columns\TextColumn::make('payer')->getStateUsing(fn (Payment $record): ?string => $record->payable?->payerName()),
            Tables\Columns\TextColumn::make('provider')->formatStateUsing(fn (string $state) => PaymentGatewayService::PROVIDERS[$state] ?? $state),
            Tables\Columns\TextColumn::make('note')->placeholder('None')->wrap(),
            Tables\Columns\TextColumn::make('created_at')->dateTime('j M Y, g:ia', config('oceanova.timezone'))->label('Started'),
        ])->filters([
            Tables\Filters\SelectFilter::make('status')->options(Payment::STATUSES),
        ])->actions([
            Tables\Actions\Action::make('check')->label('Check again')->icon('heroicon-o-arrow-path')
                ->visible(fn (Payment $record): bool => in_array($record->status, ['initiated', 'processing', 'failed'], true))
                ->action(function (Payment $record): void {
                    $after = app(PaymentGatewayService::class)->settleQuietly($record->reference);
                    \Filament\Notifications\Notification::make()->title('Payment is: '.(Payment::STATUSES[$after?->status] ?? 'unknown'))->send();
                }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Manage::route('/')];
    }
}
