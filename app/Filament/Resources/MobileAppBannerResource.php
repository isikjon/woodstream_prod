<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MobileAppBannerResource\Pages;
use App\Models\MobileAppBanner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MobileAppBannerResource extends Resource
{
    protected static ?string $model = MobileAppBanner::class;

    protected static ?string $navigationIcon = 'heroicon-o-device-phone-mobile';
    protected static ?string $navigationGroup = 'Мобильное приложение';
    protected static ?string $navigationLabel = 'Баннеры слайдера';
    protected static ?string $modelLabel = 'Баннер';
    protected static ?string $pluralModelLabel = 'Баннеры слайдера';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Баннер мобильного приложения')
                    ->description('Баннеры отображаются в слайдере на главном экране мобильного приложения. Рекомендуемый размер изображения: 1080×540 px (соотношение 2:1). Максимальный размер файла: 5 МБ. Поддерживаемые форматы изображений: JPG, PNG, WebP. Для видео: MP4, до 15 МБ, длительность до 30 секунд.')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Название (внутреннее)')
                            ->placeholder('Например: Акция весна 2026')
                            ->helperText('Название для удобства управления. Пользователи его не видят.')
                            ->maxLength(255),

                        Forms\Components\Select::make('type')
                            ->label('Тип файла')
                            ->options([
                                'image' => 'Изображение (JPG, PNG, WebP)',
                                'video' => 'Видео (MP4)',
                            ])
                            ->default('image')
                            ->required()
                            ->reactive(),

                        Forms\Components\FileUpload::make('file_path')
                            ->label('Файл баннера')
                            ->required()
                            ->directory('mobile-banners')
                            ->disk('public')
                            ->image()
                            ->imageEditor()
                            ->maxSize(5120)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->helperText('Рекомендуемый размер: 1080×540 px (2:1). Форматы: JPG, PNG, WebP. Макс. 5 МБ.')
                            ->visible(fn (Forms\Get $get) => $get('type') === 'image'),

                        Forms\Components\FileUpload::make('file_path')
                            ->label('Видеофайл баннера')
                            ->required()
                            ->directory('mobile-banners')
                            ->disk('public')
                            ->maxSize(15360)
                            ->acceptedFileTypes(['video/mp4'])
                            ->helperText('Формат: MP4. Макс. 15 МБ. Рекомендуемая длительность: до 30 сек. Разрешение: 1080×540.')
                            ->visible(fn (Forms\Get $get) => $get('type') === 'video'),

                        Forms\Components\TextInput::make('link')
                            ->label('Ссылка при нажатии')
                            ->placeholder('https://woodstream.online/catalog/...')
                            ->helperText('Куда перейдет пользователь при нажатии на баннер. Оставьте пустым если переход не нужен.')
                            ->url()
                            ->maxLength(500),

                        Forms\Components\TextInput::make('sort_order')
                            ->label('Порядок сортировки')
                            ->numeric()
                            ->default(0)
                            ->helperText('Чем меньше число, тем раньше баннер в слайдере. 0 = первый.'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Активен')
                            ->default(true)
                            ->helperText('Неактивные баннеры не отображаются в приложении.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('file_path')
                    ->label('Превью')
                    ->disk('public')
                    ->width(120)
                    ->height(60),

                Tables\Columns\TextColumn::make('title')
                    ->label('Название')
                    ->searchable()
                    ->sortable()
                    ->placeholder('Без названия'),

                Tables\Columns\BadgeColumn::make('type')
                    ->label('Тип')
                    ->colors([
                        'success' => 'image',
                        'warning' => 'video',
                    ])
                    ->formatStateUsing(fn (string $state) => $state === 'image' ? 'Фото' : 'Видео'),

                Tables\Columns\TextColumn::make('link')
                    ->label('Ссылка')
                    ->limit(30)
                    ->placeholder('—'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Активен')
                    ->boolean(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Обновлен')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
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
            'index' => Pages\ListMobileAppBanners::route('/'),
            'create' => Pages\CreateMobileAppBanner::route('/create'),
            'edit' => Pages\EditMobileAppBanner::route('/{record}/edit'),
        ];
    }
}
