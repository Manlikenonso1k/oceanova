<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\Fields;
use App\Filament\Concerns\GatedByRole;
use App\Filament\Resources\ContactMessageResource\Pages;

use App\Models\ContactMessage;
use App\Support\Staff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ContactMessageResource extends Resource
{
    use GatedByRole;

    protected static ?string $model = ContactMessage::class;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';

    protected static ?string $navigationGroup = 'Reservations';

    protected static ?string $navigationLabel = 'Messages';

    protected static ?int $navigationSort = 8;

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
            Tables\Columns\TextColumn::make('created_at')->since()->label('Received'),
            Tables\Columns\TextColumn::make('name')->searchable(),
            Tables\Columns\TextColumn::make('email')->searchable()->copyable(),
            Tables\Columns\TextColumn::make('subject')->placeholder('None')->limit(40),
            Tables\Columns\TextColumn::make('message')->limit(120)->wrap()->tooltip(fn (ContactMessage $record): string => $record->message),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\Manage::route('/')];
    }
}
