<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\Fields;
use App\Filament\Concerns\GatedByRole;
use App\Filament\Resources\MembershipPlanResource\Pages;

use App\Models\MembershipPlan;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MembershipPlanResource extends Resource
{
    use GatedByRole;

    protected static ?string $model = MembershipPlan::class;

    protected static ?string $navigationIcon = 'heroicon-o-star';

    protected static ?string $navigationGroup = 'Resort setup';

    protected static ?string $navigationLabel = 'Membership tiers';

    protected static ?int $navigationSort = 4;

    /** Only a super admin sets the price, the valid period and the discounts. */
    protected static function editors(): array
    {
        return ['super_admin'];
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Fields::name(),
            Fields::naira('price_kobo', 'Price')->helperText('Leave empty to show "Price on request" and stop online sales.'),
            Forms\Components\TextInput::make('valid_days')->label('Valid for')->suffix('days')->integer()->minValue(1)->maxValue(3650)->required()->default(30)
                ->helperText('Used for new members and renewals. Current members keep their end date.'),
            Forms\Components\TextInput::make('monthly_visits')->label('Visits each month')->integer()->minValue(1)->helperText('Leave empty for unlimited visits.'),
            Fields::percent('food_discount', 'Off food and drinks'),
            Fields::percent('room_discount', 'Off rooms'),
            Fields::percent('tent_discount', 'Off tents'),
            Fields::percent('swim_discount', 'Off swimming')->helperText('100% means free swimming.'),
            Forms\Components\TextInput::make('sort_order')->label('Position')->integer()->default(0),
            Forms\Components\Toggle::make('is_active')->label('Show on the website')->default(true)->inline(false),
            Forms\Components\Textarea::make('description')->rows(3)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            Tables\Columns\TextColumn::make('name'),
            Fields::moneyColumn('price_kobo'),
            Tables\Columns\TextColumn::make('valid_days')->label('Valid for')->suffix(' days'),
            Tables\Columns\TextColumn::make('monthly_visits')->label('Visits a month')->placeholder('Unlimited'),
            Tables\Columns\TextColumn::make('food_discount')->label('Food')->suffix('%'),
            Tables\Columns\TextColumn::make('room_discount')->label('Rooms')->suffix('%'),
            Tables\Columns\TextColumn::make('tent_discount')->label('Tents')->suffix('%'),
            Tables\Columns\TextColumn::make('swim_discount')->label('Swimming')->suffix('%'),
        ])->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Manage::route('/')];
    }
}
