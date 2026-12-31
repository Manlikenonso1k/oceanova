<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\Fields;
use App\Filament\Concerns\GatedByRole;
use App\Filament\Resources\PromotionResource\Pages;

use App\Models\Promotion;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PromotionResource extends Resource
{
    use GatedByRole;

    protected static ?string $model = Promotion::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Resort setup';

    protected static ?string $navigationLabel = 'Offers';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Fields::name(),
            Fields::percent('percent', 'Discount')->minValue(1),
            Forms\Components\TextInput::make('code')->maxLength(40)->unique(ignoreRecord: true)->helperText('Leave empty to give it to everyone without a code.'),
            Forms\Components\Select::make('applies_to')->options(Promotion::AREAS)->default('all')->required(),
            Forms\Components\DatePicker::make('starts_on')->label('Can be used from')->required(),
            Forms\Components\DatePicker::make('ends_on')->label('Can be used until')->required()->afterOrEqual('starts_on'),
            Forms\Components\DatePicker::make('stay_from')->label('For visits from')->helperText('Leave both empty for any visit date.'),
            Forms\Components\DatePicker::make('stay_to')->label('For visits until')->afterOrEqual('stay_from'),
            Forms\Components\Toggle::make('show_on_site')->label('Show on the website'),
            Forms\Components\Toggle::make('email_to_subscribers')->label('Email to newsletter subscribers')->helperText('Sent once, when the offer starts.'),
            Forms\Components\Toggle::make('is_active')->label('Switched on')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('starts_on', 'desc')->columns([
            Tables\Columns\TextColumn::make('name')->searchable(),
            Tables\Columns\TextColumn::make('percent')->suffix('%'),
            Tables\Columns\TextColumn::make('code')->placeholder('Automatic')->copyable(),
            Tables\Columns\TextColumn::make('applies_to')->formatStateUsing(fn (string $state) => Promotion::AREAS[$state] ?? $state),
            Tables\Columns\TextColumn::make('starts_on')->date('j M Y'),
            Tables\Columns\TextColumn::make('ends_on')->date('j M Y'),
            Tables\Columns\TextColumn::make('emailed_at')->label('Emailed')->since()->placeholder('No'),
            Tables\Columns\IconColumn::make('is_active')->boolean()->label('On'),
        ])->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Manage::route('/')];
    }
}
