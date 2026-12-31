<?php

namespace App\Filament\Resources\GroupEnquiryResource\Pages;

use App\Filament\Resources\GroupEnquiryResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class Manage extends ManageRecords
{
    protected static string $resource = GroupEnquiryResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
