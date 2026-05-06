<?php

namespace App\Filament\Resources\MobileAppBannerResource\Pages;

use App\Filament\Resources\MobileAppBannerResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMobileAppBanner extends CreateRecord
{
    protected static string $resource = MobileAppBannerResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
