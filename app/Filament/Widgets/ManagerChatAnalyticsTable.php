<?php

namespace App\Filament\Widgets;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\DutyManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\DB;

class ManagerChatAnalyticsTable extends BaseWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = true;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                DutyManager::query()
                    ->withCount([
                        'conversations',
                        'activeConversations',
                        'waitingConversations',
                        'closedConversations',
                    ])
                    ->addSelect([
                        'manager_msg_count' => ChatMessage::selectRaw('COUNT(*)')
                            ->whereColumn('manager_id', 'duty_managers.id')
                            ->where('sender_type', 'manager'),
                    ])
            )
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Менеджер')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('conversations_count')
                    ->label('Всего чатов')
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('active_conversations_count')
                    ->label('Активные')
                    ->badge()
                    ->color('success')
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('waiting_conversations_count')
                    ->label('Ожидают')
                    ->badge()
                    ->color('warning')
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('closed_conversations_count')
                    ->label('Закрытые')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('manager_msg_count')
                    ->label('Сообщений отправлено')
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\IconColumn::make('telegram_chat_id')
                    ->label('Telegram')
                    ->getStateUsing(fn (DutyManager $record) => !empty($record->telegram_chat_id))
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->alignCenter(),
            ])
            ->defaultSort('conversations_count', 'desc')
            ->heading('Аналитика по менеджерам')
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Статус менеджера')
                    ->options([
                        1 => 'Активные',
                        0 => 'Неактивные',
                    ])
                    ->query(function ($query, array $data) {
                        if (isset($data['value'])) {
                            $query->where('is_active', $data['value']);
                        }
                    }),
            ]);
    }
}
