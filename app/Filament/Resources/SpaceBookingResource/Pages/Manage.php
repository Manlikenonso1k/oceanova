<?php

namespace App\Filament\Resources\SpaceBookingResource\Pages;

use App\Filament\Resources\SpaceBookingResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class Manage extends ManageRecords
{
    protected static string $resource = SpaceBookingResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('New booking')->using(fn (array $data) => SpaceBookingResource::createFromAdmin($data))];
    }
}
