<?php

namespace App\Filament\Resources\FoodPackageResource\Pages;

use App\Filament\Resources\FoodPackageResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class Manage extends ManageRecords
{
    protected static string $resource = FoodPackageResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->mutateFormDataUsing(\App\Filament\Concerns\Fields::withSlug(\App\Models\FoodPackage::class))];
    }
}
