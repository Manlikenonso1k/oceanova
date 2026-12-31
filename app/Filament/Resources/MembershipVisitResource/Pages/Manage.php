<?php

namespace App\Filament\Resources\MembershipVisitResource\Pages;

use App\Filament\Resources\MembershipVisitResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class Manage extends ManageRecords
{
    protected static string $resource = MembershipVisitResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
