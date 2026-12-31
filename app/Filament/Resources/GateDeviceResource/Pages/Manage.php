<?php

namespace App\Filament\Resources\GateDeviceResource\Pages;

use App\Filament\Resources\GateDeviceResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class Manage extends ManageRecords
{
    protected static string $resource = GateDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Add reader')->successNotification(null)->using(fn (array $data) => GateDeviceResource::register($data))];
    }
}
