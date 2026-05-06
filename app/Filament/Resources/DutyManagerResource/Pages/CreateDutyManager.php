<?php

namespace App\Filament\Resources\DutyManagerResource\Pages;

use App\Filament\Resources\DutyManagerResource;
use App\Services\DutyRosterService;
use Filament\Resources\Pages\CreateRecord;

class CreateDutyManager extends CreateRecord
{
    protected static string $resource = DutyManagerResource::class;

    protected function afterCreate(): void
    {
        // После создания менеджера — перенумеровать order у всех
        app(DutyRosterService::class)->ensureUniqueOrders();
    }
}
