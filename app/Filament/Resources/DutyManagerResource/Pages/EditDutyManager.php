<?php

namespace App\Filament\Resources\DutyManagerResource\Pages;

use App\Filament\Resources\DutyManagerResource;
use App\Services\DutyRosterService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDutyManager extends EditRecord
{
    protected static string $resource = DutyManagerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        // После сохранения менеджера — перенумеровать order у всех
        app(DutyRosterService::class)->ensureUniqueOrders();
        app(DutyRosterService::class)->clearCache();
    }
}
