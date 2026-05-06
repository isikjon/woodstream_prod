<?php

namespace App\Filament\Resources\ChatConversationResource\Pages;

use App\Filament\Resources\ChatConversationResource;
use App\Models\ChatConversationEvent;
use App\Models\ChatInviteLink;
use App\Models\ChatMessage;
use Filament\Resources\Pages\CreateRecord;

class CreateChatConversation extends CreateRecord
{
    protected static string $resource = ChatConversationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Новая логика: из админки создаём именно группы.
        $data['chat_type'] = 'internal_group';
        $data['access_mode'] = 'internal';
        $data['created_by_user_id'] = auth()->id();
        $isInternalChat = true;

        if ($isInternalChat && empty($data['visitor_name'])) {
            $data['visitor_name'] = 'Внутренняя группа';
        }

        if ($isInternalChat && !array_key_exists('is_ai_enabled', $data)) {
            $data['is_ai_enabled'] = false;
        }

        if (empty($data['status'])) {
            $data['status'] = 'active';
        }

        if (empty($data['last_message_at'])) {
            $data['last_message_at'] = now();
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();

        if (!$record) {
            return;
        }

        if ($record->duty_manager_id) {
            $record->participants()->syncWithoutDetaching([
                (int) $record->duty_manager_id => ['role' => 'owner'],
            ]);
        }

        ChatMessage::create([
            'conversation_id' => $record->id,
            'sender_type' => 'system',
            'message' => 'Группа создана через админку',
            'is_read' => true,
        ]);

        ChatInviteLink::firstOrCreate(
            [
                'conversation_id' => $record->id,
                'is_active' => true,
            ],
            [
                'name' => $record->chat_title ?: 'Группа',
                'chat_group' => $record->chat_group,
                'description' => 'Ссылка 2 для входа в группу',
                'created_by_user_id' => auth()->id(),
                'require_name' => true,
            ]
        );

        ChatConversationEvent::create([
            'conversation_id' => $record->id,
            'event_type' => 'group_created',
            'description' => 'Группа создана через админку',
            'actor_user_id' => auth()->id(),
            'actor_manager_id' => $record->duty_manager_id,
        ]);
    }
}
