<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\Fields;
use App\Filament\Concerns\GatedByRole;
use App\Filament\Resources\FoodPackageResource\Pages;

use App\Models\FoodPackage;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FoodPackageResource extends Resource
{
    use GatedByRole;

    protected static ?string $model = FoodPackage::class;

    protected static ?string $navigationIcon = 'heroicon-o-cake';

    protected static ?string $navigationGroup = 'Resort setup';

    protected static ?string $navigationLabel = 'Food packages';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Fields::name(),
            Fields::naira('price_kobo', 'Price for one person')->required(),
            Forms\Components\TextInput::make('meal_options')->label('Meals to choose from')->integer()->minValue(1)->maxValue(50),
            Forms\Components\TextInput::make('sort_order')->label('Position')->integer()->default(0),
            Forms\Components\Textarea::make('description')->rows(3)->columnSpanFull(),
            Forms\Components\Toggle::make('is_active')->label('On sale')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            Tables\Columns\TextColumn::make('name')->searchable(),
            Fields::moneyColumn('price_kobo', 'One person'),
            Tables\Columns\TextColumn::make('meal_options')->label('Meal choices')->placeholder('Set meal'),
            Tables\Columns\IconColumn::make('is_active')->boolean()->label('On sale'),
        ])->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Manage::route('/')];
    }
}
