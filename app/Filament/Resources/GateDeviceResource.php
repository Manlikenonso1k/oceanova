<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\Fields;
use App\Filament\Concerns\GatedByRole;
use App\Filament\Resources\GateDeviceResource\Pages;

use App\Models\GateDevice;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GateDeviceResource extends Resource
{
    use GatedByRole;

    protected static ?string $model = GateDevice::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationGroup = 'Members';

    protected static ?string $navigationLabel = 'Card readers';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'card reader';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Fields::name()->placeholder('Main entrance'),
            Forms\Components\Toggle::make('is_active')->label('Allowed to check cards')->default(true),
        ]);
    }

    public static function register(array $data): GateDevice
    {
        $device = new GateDevice($data);
        $token = $device->issueToken();
        $device->save();
        self::showToken($token);

        return $device;
    }

    private static function showToken(string $token): void
    {
        \Filament\Notifications\Notification::make()->success()->persistent()->title('Copy this key into the reader now')
            ->body(e($token).'. It will not be shown again.')->send();
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name'),
            Tables\Columns\IconColumn::make('is_active')->boolean()->label('Allowed'),
            Tables\Columns\TextColumn::make('last_seen_at')->label('Last used')->since()->placeholder('Never'),
        ])->actions([
            Tables\Actions\EditAction::make(),
            Tables\Actions\Action::make('newKey')->label('New key')->icon('heroicon-o-key')->requiresConfirmation()
                ->modalDescription('The old key stops working at once.')
                ->action(function (GateDevice $record): void {
                    $token = $record->issueToken();
                    $record->save();
                    self::showToken($token);
                }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Manage::route('/')];
    }
}
