<?php

namespace App\Filament\Resources\ChatInviteLinkResource\Pages;

use App\Filament\Resources\ChatInviteLinkResource;
use Filament\Resources\Pages\CreateRecord;

class CreateChatInviteLink extends CreateRecord
{
    protected static string $resource = ChatInviteLinkResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['token'])) {
            $data['token'] = \App\Models\ChatInviteLink::generateToken();
        }

        $data['created_by_user_id'] = auth()->id();

        return $data;
    }
}
