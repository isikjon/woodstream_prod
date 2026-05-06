<?php

namespace App\Filament\Resources\ChatInviteLinkResource\Pages;

use App\Filament\Resources\ChatInviteLinkResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListChatInviteLinks extends ListRecords
{
    protected static string $resource = ChatInviteLinkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
