<?php

namespace App\Filament\Resources\ChatConversationResource\Pages;

use App\Filament\Resources\ChatConversationResource;
use App\Filament\Widgets\ManagerChatAnalyticsTable;
use App\Filament\Widgets\ManagerChatStatsWidget;
use App\Models\ChatConversation;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListChatConversations extends ListRecords
{
    protected static string $resource = ChatConversationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Создать чат / группу')
                ->icon('heroicon-o-plus'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Все')
                ->badge(ChatConversation::count()),
            'active' => Tab::make('Активные')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'active'))
                ->badge(ChatConversation::where('status', 'active')->count())
                ->badgeColor('success'),
            'waiting' => Tab::make('Ожидают')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'waiting'))
                ->badge(ChatConversation::where('status', 'waiting')->count())
                ->badgeColor('warning'),
            'unread' => Tab::make('Непрочитанные')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('unread_count', '>', 0))
                ->badge(ChatConversation::where('unread_count', '>', 0)->count())
                ->badgeColor('danger'),
            'closed' => Tab::make('Закрытые')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'closed'))
                ->badge(ChatConversation::where('status', 'closed')->count()),
        ];
    }
}
