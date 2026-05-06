<?php

namespace App\Filament\Resources\DutyManagerResource\Pages;

use App\Filament\Resources\DutyManagerResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDutyManagers extends ListRecords
{
    protected static string $resource = DutyManagerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
