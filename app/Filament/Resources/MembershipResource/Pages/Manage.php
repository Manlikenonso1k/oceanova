<?php

namespace App\Filament\Resources\MembershipResource\Pages;

use App\Filament\Resources\MembershipResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class Manage extends ManageRecords
{
    protected static string $resource = MembershipResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('New member')->mutateFormDataUsing(fn (array $data): array => [...$data, 'number' => \App\Models\Membership::newNumber(), 'status' => 'pending'])];
    }
}
