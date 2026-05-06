<?php

namespace App\Filament\Resources\MobileAppBannerResource\Pages;

use App\Filament\Resources\MobileAppBannerResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMobileAppBanners extends ListRecords
{
    protected static string $resource = MobileAppBannerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Добавить баннер'),
        ];
    }
}
