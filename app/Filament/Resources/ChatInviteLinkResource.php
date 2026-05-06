<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ChatInviteLinkResource\Pages;
use App\Models\ChatInviteLink;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ChatInviteLinkResource extends Resource
{
    protected static ?string $model = ChatInviteLink::class;

    protected static ?string $navigationIcon = 'heroicon-o-link';
    protected static ?string $navigationLabel = 'Приватные ссылки чата';
    protected static ?string $modelLabel = 'Ссылка чата';
    protected static ?string $pluralModelLabel = 'Ссылки чата';
    protected static ?string $navigationGroup = 'Управление';
    protected static ?int $navigationSort = 6;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Параметры ссылки')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Название')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('chat_group')
                            ->label('Группа / категория')
                            ->maxLength(100),
                        Forms\Components\Textarea::make('description')
                            ->label('Описание')
                            ->rows(3),
                        Forms\Components\TextInput::make('token')
                            ->label('Токен')
                            ->helperText('Можно оставить пустым — сгенерируется автоматически')
                            ->maxLength(120)
                            ->dehydrateStateUsing(fn (?string $state) => $state ? strtolower(trim($state)) : null)
                            ->unique(ignoreRecord: true),
                        Forms\Components\TextInput::make('conversation_id')
                            ->label('Привязанный чат ID')
                            ->disabled()
                            ->dehydrated(false)
                            ->visibleOn('edit'),
                    ])->columns(2),

                Forms\Components\Section::make('Ограничения доступа')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label('Активна')
                            ->default(true),
                        Forms\Components\Toggle::make('require_name')
                            ->label('Обязательно имя')
                            ->default(true),
                        Forms\Components\TextInput::make('max_uses')
                            ->label('Лимит открытий')
                            ->numeric()
                            ->minValue(1)
                            ->nullable(),
                        Forms\Components\DateTimePicker::make('expires_at')
                            ->label('Срок действия до')
                            ->native(false),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->description(fn (ChatInviteLink $record) => $record->chat_group ?: null),
                Tables\Columns\TextColumn::make('public_url')
                    ->label('Ссылка')
                    ->copyable()
                    ->copyMessage('Ссылка скопирована')
                    ->limit(70),
                Tables\Columns\TextColumn::make('uses_count')
                    ->label('Открытий')
                    ->sortable(),
                Tables\Columns\TextColumn::make('conversation_id')
                    ->label('Чат ID')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Активна')
                    ->boolean(),
                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Истекает')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Создана')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Только активные')
                    ->trueLabel('Активные')
                    ->falseLabel('Неактивные')
                    ->native(false),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('open')
                    ->label('Открыть')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (ChatInviteLink $record) => $record->public_url)
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListChatInviteLinks::route('/'),
            'create' => Pages\CreateChatInviteLink::route('/create'),
            'edit' => Pages\EditChatInviteLink::route('/{record}/edit'),
        ];
    }
}
