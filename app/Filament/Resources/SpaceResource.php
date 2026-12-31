<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\Fields;
use App\Filament\Concerns\GatedByRole;
use App\Filament\Resources\SpaceResource\Pages;

use App\Models\Space;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SpaceResource extends Resource
{
    use GatedByRole;

    protected static ?string $model = Space::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationGroup = 'Resort setup';

    protected static ?string $navigationLabel = 'Tents and prices';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'tent option';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Fields::name(),
            Fields::naira('price_kobo', 'Price for one day')->helperText('Leave empty to take requests only.'),
            Forms\Components\TextInput::make('capacity')->label('Holds how many people')->integer()->minValue(1),
            Forms\Components\TextInput::make('sort_order')->label('Position')->integer()->default(0),
            Forms\Components\Select::make('areas')->relationship('areas', 'name')->multiple()->preload()->required()->columnSpanFull()
                ->helperText('Options that share an area cannot be booked on the same day.'),
            Forms\Components\Textarea::make('description')->rows(3)->columnSpanFull(),
            Forms\Components\FileUpload::make('image')->image()->disk('public')->directory('tents')->maxSize(300)->helperText('Up to 300 KB.')->columnSpanFull(),
            Forms\Components\Toggle::make('is_active')->label('Show and take bookings')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            Tables\Columns\TextColumn::make('name')->searchable(),
            Fields::moneyColumn('price_kobo', 'One day'),
            Tables\Columns\TextColumn::make('capacity')->label('Holds')->numeric(),
            Tables\Columns\TextColumn::make('areas.name')->badge(),
            Tables\Columns\IconColumn::make('is_active')->boolean()->label('On sale'),
        ])->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Manage::route('/')];
    }
}
