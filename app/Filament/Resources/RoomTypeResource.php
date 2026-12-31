<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\Fields;
use App\Filament\Concerns\GatedByRole;
use App\Filament\Resources\RoomTypeResource\Pages;

use App\Models\RoomType;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RoomTypeResource extends Resource
{
    use GatedByRole;

    protected static ?string $model = RoomType::class;

    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationGroup = 'Resort setup';

    protected static ?string $navigationLabel = 'Rooms and prices';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Fields::name(),
            Fields::naira('price_kobo', 'Price for one night')->helperText('Bookings already made keep their old price.'),
            Forms\Components\TextInput::make('capacity')->label('Sleeps')->integer()->minValue(1)->maxValue(20)->required()->default(2),
            Forms\Components\TextInput::make('sort_order')->label('Position')->integer()->default(0),
            Forms\Components\Textarea::make('description')->rows(3)->columnSpanFull(),
            Forms\Components\TagsInput::make('features')->placeholder('Type and press Enter')->columnSpanFull(),
            Forms\Components\FileUpload::make('image')->image()->disk('public')->directory('rooms')->maxSize(300)->helperText('Up to 300 KB.')->columnSpanFull(),
            Forms\Components\Toggle::make('is_active')->label('Show and take bookings')->default(true),
            Forms\Components\Repeater::make('rooms')->label('Rooms of this type')->relationship()->deletable(false)->columnSpanFull()->columns(2)->collapsed()
                ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                ->helperText('To close a room for repairs, switch it off.')
                ->schema([Fields::name(), Forms\Components\Toggle::make('is_active')->label('In use')->default(true)->inline(false)]),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            Tables\Columns\TextColumn::make('name')->searchable(),
            Fields::moneyColumn('price_kobo', 'One night'),
            Tables\Columns\TextColumn::make('capacity')->label('Sleeps'),
            Tables\Columns\TextColumn::make('rooms_count')->counts(['rooms' => fn ($q) => $q->where('is_active', true)])->label('Rooms in use'),
            Tables\Columns\IconColumn::make('is_active')->boolean()->label('On sale'),
        ])->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Manage::route('/')];
    }
}
