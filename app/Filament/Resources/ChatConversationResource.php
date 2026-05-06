<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ChatConversationResource\Pages;
use App\Models\ChatConversation;
use App\Models\DutyManager;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ChatConversationResource extends Resource
{
    protected static ?string $model = ChatConversation::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationLabel = 'Чаты';
    protected static ?string $modelLabel = 'Чат';
    protected static ?string $pluralModelLabel = 'Чаты';
    protected static ?string $navigationGroup = 'Управление';
    protected static ?int $navigationSort = 5;

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('unread_count', '>', 0)->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Информация о посетителе')
                    ->schema([
                        Forms\Components\TextInput::make('visitor_name')
                            ->label('Имя')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('visitor_email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('visitor_phone')
                            ->label('Телефон')
                            ->tel()
                            ->maxLength(50),
                    ])->columns(3),
                Forms\Components\Section::make('Детали чата')
                    ->schema([
                        Forms\Components\TextInput::make('chat_title')
                            ->label('Название чата')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('chat_group')
                            ->label('Группа / категория')
                            ->maxLength(100),
                        Forms\Components\Select::make('chat_type')
                            ->label('Тип чата')
                            ->options([
                                'website_open' => 'Открытый с сайта',
                                'external_private' => 'Приватный по ссылке',
                                'internal_group' => 'Внутренний групповой',
                                'internal_dm' => 'Внутренний личный',
                                'broadcast' => 'Лента / анонсы',
                            ])
                            ->default('internal_group')
                            ->disabledOn('create')
                            ->helperText('Новые чаты из админки создаются как внутренние группы')
                            ->required(),
                        Forms\Components\Select::make('access_mode')
                            ->label('Режим доступа')
                            ->options([
                                'open' => 'Открытый',
                                'invite_only' => 'Только по ссылке',
                                'internal' => 'Только сотрудники',
                            ])
                            ->default('internal')
                            ->disabledOn('create')
                            ->required(),
                        Forms\Components\Select::make('duty_manager_id')
                            ->label('Менеджер')
                            ->options(DutyManager::active()->ordered()->pluck('name', 'id'))
                            ->searchable(),
                        Forms\Components\Select::make('participants')
                            ->label('Участники')
                            ->relationship('participants', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable(),
                        Forms\Components\Select::make('status')
                            ->label('Статус')
                            ->options([
                                'active' => 'Активный',
                                'waiting' => 'Ожидает',
                                'closed' => 'Закрыт',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('product_name')
                            ->label('Товар')
                            ->disabled(),
                        Forms\Components\Toggle::make('is_ai_enabled')
                            ->label('ИИ-консультант включен')
                            ->helperText('Если включено, ИИ будет отвечать клиенту автоматически.')
                            ->default(true),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                Tables\Columns\TextColumn::make('visitor_name')
                    ->label('Посетитель')
                    ->default('Гость')
                    ->description(fn ($record) => $record->visitor_phone ?: $record->visitor_email)
                    ->searchable(['visitor_name', 'visitor_phone', 'visitor_email']),
                Tables\Columns\TextColumn::make('chat_type')
                    ->label('Тип')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'website_open' => 'Сайт',
                        'external_private' => 'Приватный',
                        'internal_group' => 'Внутр. группа',
                        'internal_dm' => 'Внутр. личный',
                        'broadcast' => 'Лента',
                        default => $state ?: '—',
                    })
                    ->color(fn ($state) => match ($state) {
                        'external_private' => 'warning',
                        'internal_group', 'internal_dm' => 'info',
                        'broadcast' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('chat_group')
                    ->label('Группа')
                    ->placeholder('—')
                    ->searchable(),
                Tables\Columns\TextColumn::make('product_name')
                    ->label('Товар')
                    ->limit(30)
                    ->tooltip(fn ($record) => $record->product_name)
                    ->placeholder('—'),
                Tables\Columns\ToggleColumn::make('is_ai_enabled')
                    ->label('ИИ')
                    ->tooltip('Включить автоматические ответы ИИ'),
                Tables\Columns\TextColumn::make('manager.name')
                    ->label('Менеджер')
                    ->placeholder('Не назначен')
                    ->badge()
                    ->color(fn ($record) => $record->duty_manager_id ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('participants.name')
                    ->label('Участники')
                    ->formatStateUsing(fn ($state) => is_array($state) ? implode(', ', $state) : ($state ?? ''))
                    ->limit(40)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('messages_count')
                    ->label('Сообщений')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('unread_count')
                    ->label('Непрочитано')
                    ->alignCenter()
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'gray'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'active' => 'Активный',
                        'waiting' => 'Ожидает',
                        'closed' => 'Закрыт',
                        default => $state,
                    })
                    ->color(fn ($state) => match ($state) {
                        'active' => 'success',
                        'waiting' => 'warning',
                        'closed' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('last_message_at')
                    ->label('Последнее сообщение')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Создан')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('last_message_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'active' => 'Активный',
                        'waiting' => 'Ожидает',
                        'closed' => 'Закрыт',
                    ]),
                Tables\Filters\SelectFilter::make('duty_manager_id')
                    ->label('Менеджер')
                    ->options(DutyManager::active()->ordered()->pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('chat_type')
                    ->label('Тип чата')
                    ->options([
                        'website_open' => 'Открытый с сайта',
                        'external_private' => 'Приватный по ссылке',
                        'internal_group' => 'Внутренний групповой',
                        'internal_dm' => 'Внутренний личный',
                        'broadcast' => 'Лента / анонсы',
                    ]),
                Tables\Filters\Filter::make('has_unread')
                    ->label('Непрочитанные')
                    ->query(fn (Builder $query) => $query->where('unread_count', '>', 0)),
                Tables\Filters\Filter::make('today')
                    ->label('Сегодня')
                    ->query(fn (Builder $query) => $query->whereDate('created_at', today())),
            ])
            ->actions([
                Tables\Actions\Action::make('open_chat')
                    ->label('Открыть чат')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->url(fn ($record) => ChatConversationResource::getUrl('view', ['record' => $record]))
                    ->color('primary'),
                Tables\Actions\Action::make('assign')
                    ->label('Назначить')
                    ->icon('heroicon-o-user-plus')
                    ->form([
                        Forms\Components\Select::make('duty_manager_id')
                            ->label('Менеджер')
                            ->options(DutyManager::active()->ordered()->pluck('name', 'id'))
                            ->required(),
                    ])
                    ->action(function (ChatConversation $record, array $data): void {
                        $record->update(['duty_manager_id' => $data['duty_manager_id']]);
                    })
                    ->hidden(fn ($record) => $record->status === 'closed'),
                Tables\Actions\Action::make('close')
                    ->label('Закрыть')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn (ChatConversation $record) => $record->close())
                    ->hidden(fn ($record) => $record->status === 'closed'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->poll('10s');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListChatConversations::route('/'),
            'create' => Pages\CreateChatConversation::route('/create'),
            'view' => Pages\ViewChatConversation::route('/{record}'),
            'edit' => Pages\EditChatConversation::route('/{record}/edit'),
        ];
    }
}
