<?php

namespace App\Filament\Resources\MobileAppBannerResource\Pages;

use App\Filament\Resources\MobileAppBannerResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMobileAppBanner extends EditRecord
{
    protected static string $resource = MobileAppBannerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
