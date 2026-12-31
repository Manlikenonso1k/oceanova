<?php

namespace App\Filament\Concerns;

use App\Models\RoomBooking;
use App\Models\SpaceBooking;
use App\Services\BookingWorkflowService;
use App\Support\Staff;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/** The buttons, filters and guest fields that room and tent bookings share. */
class BookingActions
{
    public static function guestFields(): array
    {
        return [
            Forms\Components\TextInput::make('guest_name')->required()->maxLength(255),
            Forms\Components\TextInput::make('guest_phone')->required()->maxLength(50),
            Forms\Components\TextInput::make('guest_email')->email()->maxLength(255),
            Forms\Components\TextInput::make('guests')->label('People')->integer()->minValue(1)->default(1)->required(),
            Forms\Components\TextInput::make('member_number')->label('Member number')->visibleOn('create')->helperText('Adds the member discount.'),
            Forms\Components\Textarea::make('notes')->rows(2)->columnSpanFull(),
            Forms\Components\Textarea::make('staff_remark')->label('Staff notes')->rows(2)->columnSpanFull(),
        ];
    }

    /** Stop the form and show the reason in plain words. */
    public static function guard(\Closure $work): mixed
    {
        try {
            return $work();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            throw new \Filament\Support\Exceptions\Halt;
        }
    }

    public static function filters(string $model): array
    {
        return [
            Tables\Filters\SelectFilter::make('status')->options($model::statuses())->multiple(),
            Tables\Filters\Filter::make('dates')->form([
                Forms\Components\DatePicker::make('from'),
                Forms\Components\DatePicker::make('until'),
            ])->query(fn (Builder $query, array $data) => $query
                ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('ends_on', '>=', $d))
                ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('starts_on', '<=', $d))),
        ];
    }

    public static function make(): array
    {
        $workflow = fn (): BookingWorkflowService => app(BookingWorkflowService::class);

        return [
            Tables\Actions\Action::make('confirm')->icon('heroicon-o-check')->color('success')->requiresConfirmation()
                ->visible(fn ($record): bool => in_array($record->status, ['pending', 'review', 'expired'], true))
                ->action(fn (RoomBooking|SpaceBooking $record) => self::guard(fn () => $workflow()->confirm($record)))
                ->successNotificationTitle('Booking confirmed'),
            Tables\Actions\Action::make('decline')->icon('heroicon-o-x-mark')->color('danger')
                ->visible(fn ($record): bool => in_array($record->status, ['pending', 'review'], true))
                ->form([Forms\Components\Textarea::make('reason')->label('What should we tell the guest?')->required()->maxLength(1000)])
                ->action(fn (RoomBooking|SpaceBooking $record, array $data) => $workflow()->decline($record, $data['reason'])),
            Tables\Actions\ActionGroup::make([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('paid')->label('Mark as paid')->icon('heroicon-o-banknotes')->requiresConfirmation()
                    ->modalDescription('Use this for cash or a bank transfer that you have received.')
                    ->visible(fn ($record): bool => Staff::is(Staff::MANAGERS) && $record->payment_status !== 'paid' && in_array($record->status, ['pending', 'confirmed', 'review'], true))
                    ->action(fn (RoomBooking|SpaceBooking $record) => $record->update(['payment_status' => 'paid', 'staff_remark' => trim($record->staff_remark."\nPaid at the desk, marked by ".auth()->user()->name.' on '.now()->format('j M Y'))])),
                Tables\Actions\Action::make('cancel')->label('Cancel booking')->icon('heroicon-o-trash')->color('danger')
                    ->visible(fn ($record): bool => $record->status === 'confirmed')
                    ->form([Forms\Components\Textarea::make('reason')->label('What should we tell the guest?')->required()->maxLength(1000)])
                    ->modalDescription('The dates become free at once. Refunds are made in the payment provider\'s own dashboard.')
                    ->action(fn (RoomBooking|SpaceBooking $record, array $data) => $workflow()->decline($record, $data['reason'], 'cancelled')),
            ]),
        ];
    }
}
