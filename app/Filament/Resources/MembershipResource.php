<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\Fields;
use App\Filament\Concerns\GatedByRole;
use App\Filament\Resources\MembershipResource\Pages;
use App\Models\MembershipPlan;
use App\Services\BookingWorkflowService;
use App\Models\Membership;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MembershipResource extends Resource
{
    use GatedByRole;

    protected static ?string $model = Membership::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'Members';

    protected static ?string $navigationLabel = 'Members';

    protected static ?int $navigationSort = 1;

    protected static function viewers(): array
    {
        return Staff::RESERVATIONS;
    }

    public static function form(Form $form): Form
    {
        // Only managers can open the health details.
        $managers = fn (): bool => Staff::is(Staff::MANAGERS);

        return $form->schema([
            Fields::name(),
            Forms\Components\Select::make('membership_plan_id')->label('Tier')->options(fn () => MembershipPlan::query()->orderBy('sort_order')->pluck('name', 'id'))->required(),
            Forms\Components\TextInput::make('email')->email()->required()->maxLength(255),
            Forms\Components\TextInput::make('phone')->required()->maxLength(50),
            Forms\Components\TextInput::make('next_of_kin_name')->maxLength(255),
            Forms\Components\TextInput::make('next_of_kin_phone')->maxLength(50),
            Forms\Components\Textarea::make('address')->rows(2)->columnSpanFull(),
            Forms\Components\Section::make('Health details')->description('Private. Only managers can see this.')->visible($managers)->collapsed()->columns(2)->schema([
                Forms\Components\Textarea::make('allergies')->rows(2),
                Forms\Components\Textarea::make('health_notes')->rows(2),
                Forms\Components\Select::make('genotype')->options(array_combine($g = ['AA', 'AS', 'AC', 'SS', 'SC', 'CC'], $g)),
            ]),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            Tables\Columns\TextColumn::make('number')->searchable()->copyable(),
            Tables\Columns\TextColumn::make('name')->searchable(),
            Tables\Columns\TextColumn::make('phone')->searchable(),
            Tables\Columns\TextColumn::make('plan.name')->label('Tier'),
            Fields::bookingStatus(Membership::STATUSES),
            Tables\Columns\TextColumn::make('ends_on')->label('Valid until')->date('j M Y')->placeholder('Not started')->sortable()
                ->color(fn (Membership $record): string => $record->isValid() ? 'success' : 'danger'),
            Tables\Columns\IconColumn::make('card')->label('Card')->boolean()->getStateUsing(fn (Membership $record): bool => filled($record->card_uid)),
        ])->filters([
            Tables\Filters\SelectFilter::make('status')->options(Membership::STATUSES),
            Tables\Filters\SelectFilter::make('membership_plan_id')->label('Tier')->relationship('plan', 'name'),
        ])->actions([
            Tables\Actions\Action::make('card')->label('Link card')->icon('heroicon-o-credit-card')
                ->visible(fn (): bool => Staff::is(Staff::RESERVATIONS))
                ->form([
                    Forms\Components\TextInput::make('card_uid')->label('Card number')->autofocus()->maxLength(60)
                        ->helperText('Click here and tap the card on the USB reader. Leave empty to remove a lost card.')
                        ->rule(fn (Membership $record) => function (string $attribute, $value, \Closure $fail) use ($record): void {
                            $uid = Membership::normaliseCard($value);
                            if ($uid === null) {
                                return;
                            }
                            if (strlen($uid) < 6 || strlen($uid) > 40) {
                                $fail('That does not look like a card number.');
                            } elseif (Membership::query()->where('card_uid', $uid)->whereKeyNot($record->id)->exists()) {
                                $fail('This card belongs to another member.');
                            }
                        }),
                ])
                ->action(fn (Membership $record, array $data) => $record->update(['card_uid' => $uid = Membership::normaliseCard($data['card_uid'] ?? null), 'card_linked_at' => $uid ? now() : null]))
                ->successNotificationTitle('Card saved'),
            Tables\Actions\ActionGroup::make([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('activate')->label('Paid at the desk')->icon('heroicon-o-banknotes')->requiresConfirmation()
                    ->visible(fn (Membership $record): bool => Staff::is(Staff::MANAGERS) && $record->status !== 'suspended')
                    ->modalDescription(fn (Membership $record): string => "This gives {$record->name} another {$record->plan->valid_days} days. Only do this after you have received the money.")
                    ->action(fn (Membership $record) => app(BookingWorkflowService::class)->activateMembership($record)),
                Tables\Actions\Action::make('suspend')->icon('heroicon-o-no-symbol')->color('danger')->requiresConfirmation()
                    ->visible(fn (Membership $record): bool => Staff::is(Staff::MANAGERS) && $record->status === 'active')
                    ->action(fn (Membership $record) => $record->update(['status' => 'suspended'])),
                Tables\Actions\Action::make('resume')->label('Lift suspension')->icon('heroicon-o-check')->requiresConfirmation()
                    ->visible(fn (Membership $record): bool => Staff::is(Staff::MANAGERS) && $record->status === 'suspended')
                    ->action(fn (Membership $record) => $record->update(['status' => 'active'])),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Manage::route('/')];
    }
}
