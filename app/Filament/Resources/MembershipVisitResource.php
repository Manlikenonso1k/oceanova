<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\Fields;
use App\Filament\Concerns\GatedByRole;
use App\Filament\Resources\MembershipVisitResource\Pages;

use App\Models\MembershipVisit;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MembershipVisitResource extends Resource
{
    use GatedByRole;

    protected static ?string $model = MembershipVisit::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Members';

    protected static ?string $navigationLabel = 'Entrance log';

    protected static ?int $navigationSort = 3;

    protected static function viewers(): array
    {
        return Staff::RESERVATIONS;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            Tables\Columns\TextColumn::make('created_at')->dateTime('j M Y, g:ia', config('oceanova.timezone'))->label('Time'),
            Tables\Columns\TextColumn::make('membership.name')->label('Member')->placeholder('Unknown card')->searchable(),
            Tables\Columns\TextColumn::make('membership.number')->label('Number'),
            Tables\Columns\TextColumn::make('kind')->formatStateUsing(fn (string $state) => $state === 'swim' ? 'Swimming' : 'Entrance'),
            Tables\Columns\IconColumn::make('allowed')->boolean()->label('Let in'),
            Tables\Columns\TextColumn::make('reason')->placeholder(''),
            Tables\Columns\TextColumn::make('device.name')->label('Reader')->placeholder('Staff'),
        ])->filters([Tables\Filters\TernaryFilter::make('allowed')->label('Let in')]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Manage::route('/')];
    }
}
