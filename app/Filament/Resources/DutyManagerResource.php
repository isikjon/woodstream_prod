<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DutyManagerResource\Pages;
use App\Models\DutyManager;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DutyManagerResource extends Resource
{
    protected static ?string $model = DutyManager::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationLabel = 'Дежурные менеджеры';
    protected static ?string $modelLabel = 'Дежурный менеджер';
    protected static ?string $pluralModelLabel = 'Дежурные менеджеры';
    protected static ?string $navigationGroup = 'Управление';
    protected static ?int $navigationSort = 9;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Основная информация')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Имя менеджера')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->label('Телефон')
                            ->tel()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Активен')
                            ->default(true),
                        Forms\Components\TextInput::make('order')
                            ->label('Порядок')
                            ->numeric()
                            ->default(0),
                    ])->columns(2),
                Forms\Components\Section::make('Контакты')
                    ->schema([
                        Forms\Components\TextInput::make('vk')
                            ->label('ВКонтакте')
                            ->maxLength(255)
                            ->placeholder('https://vk.com/id123 или id123')
                            ->helperText('Ссылка на профиль ВКонтакте или ID'),
                        Forms\Components\TextInput::make('instagram')
                            ->label('Instagram')
                            ->maxLength(255)
                            ->prefix('@'),
                        Forms\Components\TextInput::make('telegram')
                            ->label('Telegram (имя пользователя)')
                            ->maxLength(255)
                            ->prefix('@')
                            ->helperText('Введите username без @'),
                        Forms\Components\TextInput::make('avatar_url')
                            ->label('Аватар (URL)')
                            ->url()
                            ->maxLength(255)
                            ->placeholder('https://...'),
                    ])->columns(3),
                Forms\Components\Section::make('Telegram уведомления')
                    ->schema([
                        Forms\Components\Placeholder::make('telegram_status')
                            ->label('Статус подключения')
                            ->content(function ($record) {
                                if (!$record) {
                                    return 'Сохраните менеджера для настройки уведомлений';
                                }
                                if ($record->telegram_chat_id) {
                                    return '✅ Подключен — уведомления о чатах будут приходить в Telegram';
                                }
                                return '❌ Не подключен';
                            }),
                        Forms\Components\Placeholder::make('telegram_instructions')
                            ->label('Как подключить')
                            ->content(function ($record) {
                                if ($record && $record->telegram_chat_id) {
                                    return 'Для отключения менеджер должен отправить /disconnect боту';
                                }
                                return 'Менеджер должен: 1) Указать свой Telegram username выше 2) Написать боту @WoodStreamBot команду /connect';
                            })
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('telegram_chat_id')
                            ->label('ID чата (заполняется автоматически)')
                            ->disabled()
                            ->dehydrated(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Имя')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\ImageColumn::make('avatar_url')
                    ->label('Аватар')
                    ->circular()
                    ->height(36),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Телефон')
                    ->copyable(),
                Tables\Columns\TextColumn::make('vk')
                    ->label('ВКонтакте')
                    ->placeholder('—')
                    ->url(fn ($record) => $record->vk_link)
                    ->openUrlInNewTab(),
                Tables\Columns\TextColumn::make('telegram')
                    ->label('Telegram')
                    ->placeholder('—'),
                Tables\Columns\IconColumn::make('telegram_chat_id')
                    ->label('TG уведомления')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->getStateUsing(fn ($record) => !empty($record->telegram_chat_id)),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Активен')
                    ->boolean(),
                Tables\Columns\TextColumn::make('order')
                    ->label('Порядок')
                    ->sortable(),
            ])
            ->defaultSort('order')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Активность'),
                Tables\Filters\Filter::make('telegram_connected')
                    ->label('TG подключен')
                    ->query(fn ($query) => $query->whereNotNull('telegram_chat_id')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('test_notification')
                    ->label('Тест')
                    ->icon('heroicon-o-bell')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Отправить тестовое уведомление')
                    ->modalDescription('Менеджеру придёт тестовое сообщение в Telegram')
                    ->action(function (DutyManager $record) {
                        if (!$record->telegram_chat_id) {
                            \Filament\Notifications\Notification::make()
                                ->title('Telegram не подключен')
                                ->danger()
                                ->send();
                            return;
                        }
                        
                        app(\App\Services\TelegramService::class)->sendMessage(
                            $record->telegram_chat_id,
                            "🔔 Тестовое уведомление\n\nЕсли вы видите это сообщение — уведомления о чатах работают!"
                        );
                        
                        \Filament\Notifications\Notification::make()
                            ->title('Уведомление отправлено')
                            ->success()
                            ->send();
                    })
                    ->visible(fn ($record) => !empty($record->telegram_chat_id)),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDutyManagers::route('/'),
            'create' => Pages\CreateDutyManager::route('/create'),
            'edit' => Pages\EditDutyManager::route('/{record}/edit'),
        ];
    }
}
