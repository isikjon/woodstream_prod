<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OldProductResource\Pages;
use App\Filament\Resources\OldProductResource\RelationManagers;
use App\Filament\Forms\Components\CroppableFileUpload;
use App\Models\OldProduct;
use App\Models\OldCity;
use App\Models\OldCountry;
use App\Models\OldStyle;
use App\Models\OldCategory;
use App\Models\Material;
use App\Models\BookingManager;
use Illuminate\Support\Facades\Cache;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OldProductResource extends Resource
{
    protected static ?string $model = OldProduct::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationLabel = 'Товары';

    protected static ?string $modelLabel = 'Товар';

    protected static ?string $pluralModelLabel = 'Товары';

    protected static ?int $navigationSort = -999;

    protected static ?array $categoryOptionsCache = null;
    protected static ?array $styleOptionsCache = null;
    protected static ?array $materialOptionsCache = null;
    protected static ?array $cityOptionsCache = null;
    protected static ?array $countryOptionsCache = null;
    protected static ?array $bookingManagerOptionsCache = null;

    public static function form(Form $form): Form
    {
        $cityOptions = static::getCityOptions();
        $countryOptions = static::getCountryOptions();
        $categoryOptions = static::getCategoryOptions();
        $styleOptions = static::getStyleOptions();
        $materialOptions = static::getMaterialOptions();
        $managerOptions = static::getBookingManagerOptions();

        return $form
            ->schema([
                Forms\Components\Grid::make([
                    'sm' => 1,
                    'lg' => 12,
                ])->schema([
                    Forms\Components\Group::make([
                        Forms\Components\TextInput::make('name')
                            ->label('Название')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                if (!empty($state)) {
                                    $slug = \Str::slug($state);
                                    $set('slug', $slug);
                                }
                            })
                            ->extraInputAttributes(['class' => 'font-bold'])
                            ->columnSpan(12),
                        Forms\Components\TextInput::make('model')
                            ->label('Артикул')
                            ->required()
                            ->maxLength(255)
                            ->extraInputAttributes(['class' => 'font-bold'])
                            ->columnSpan(4),
                        Forms\Components\TextInput::make('slug')
                            ->label('URL (slug)')
                            ->maxLength(255)
                            ->helperText('Автоматически генерируется из названия, можно изменить вручную')
                            ->extraInputAttributes(['class' => 'font-bold'])
                            ->columnSpan(8),
                        Forms\Components\Select::make('city_id')
                            ->label('Город')
                            ->options($cityOptions)
                            ->searchable()
                            ->preload()
                            ->extraAttributes(['class' => 'font-bold'])
                            ->columnSpan(6),
                        Forms\Components\Select::make('id_country')
                            ->label('Страна')
                            ->options($countryOptions)
                            ->searchable()
                            ->preload()
                            ->extraAttributes(['class' => 'font-bold'])
                            ->columnSpan(6),
                        Forms\Components\Select::make('categories')
                            ->label('Категории')
                            ->multiple()
                            ->relationship('categories', 'name')
                            ->options($categoryOptions)
                            ->searchable()
                            ->preload()
                            ->helperText('Выберите одну или несколько категорий для товара')
                            ->required()
                            ->extraAttributes(['class' => 'font-bold'])
                            ->columnSpan(12),
                        Forms\Components\Select::make('styles')
                            ->label('Стили')
                            ->multiple()
                            ->relationship('styles', 'name')
                            ->options($styleOptions)
                            ->searchable()
                            ->preload()
                            ->extraAttributes(['class' => 'font-bold'])
                            ->columnSpan(12),
                        Forms\Components\Select::make('materials')
                            ->label('Материалы')
                            ->multiple()
                            ->relationship('materials', 'name')
                            ->options($materialOptions)
                            ->searchable()
                            ->preload()
                            ->helperText('Выберите один или несколько материалов')
                            ->extraAttributes(['class' => 'font-bold'])
                            ->columnSpan(12),
                        Forms\Components\Textarea::make('size')
                            ->label('Размеры')
                            ->rows(3)
                            ->maxLength(500)
                            ->extraInputAttributes(['class' => 'font-bold'])
                            ->columnSpan(12),
                        Forms\Components\TextInput::make('century')
                            ->label('Век')
                            ->maxLength(255)
                            ->extraInputAttributes(['class' => 'font-bold'])
                            ->columnSpan(6),
                        Forms\Components\RichEditor::make('description')
                            ->label('Описание')
                            ->maxLength(5000)
                            ->columnSpan(12)
                            ->extraAttributes([
                                'style' => 'max-height: 170px;',
                            ]),
                        Forms\Components\TextInput::make('price')
                            ->label('Цена')
                            ->numeric()
                            ->prefix('₽')
                            ->extraInputAttributes(['class' => 'font-bold'])
                            ->columnSpan(6),
                        Forms\Components\TextInput::make('special')
                            ->label('Спец. цена')
                            ->numeric()
                            ->prefix('₽')
                            ->extraInputAttributes(['class' => 'font-bold'])
                            ->columnSpan(6),
                        Forms\Components\TextInput::make('manual_priority')
                            ->label('Приоритет')
                            ->numeric()
                            ->minValue(1)
                            ->extraInputAttributes(['class' => 'font-bold'])
                            ->columnSpan(6),
                        Forms\Components\Toggle::make('is_hit')
                            ->label('🔥 Хит (показывать в блоке «Хиты» на главной)')
                            ->helperText('Включите вручную, чтобы товар всегда попадал в хиты независимо от просмотров')
                            ->default(false)
                            ->columnSpan(12),
                        Forms\Components\Placeholder::make('views_info')
                            ->label('Просмотры карточки')
                            ->content(fn (?OldProduct $record): string => $record
                                ? 'Всего: ' . (int)($record->views_total ?? 0) . '  |  За 6 мес.: ' . (int)($record->views_6m ?? 0)
                                : '—')
                            ->helperText('views_6m обновляется каждую ночь командой products:recalculate-views-6m')
                            ->columnSpan(12),
                        Forms\Components\Textarea::make('comment')
                            ->label('Внутренние заметки')
                            ->rows(5)
                            ->autosize()
                            ->helperText('Секретные заметки, видны только в админке')
                            ->formatStateUsing(function ($state) {
                                if (!$state) {
                                    return $state;
                                }
                                $decoded = html_entity_decode($state, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                                return strip_tags($decoded);
                            })
                            ->dehydrateStateUsing(function ($state) {
                                if (!$state) {
                                    return $state;
                                }
                                $decoded = html_entity_decode($state, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                                return strip_tags($decoded);
                            })
                            ->extraAttributes(['class' => 'font-bold', 'style' => 'resize: vertical; min-height: 100px;'])
                            ->columnSpan(12),
                        Forms\Components\Toggle::make('online')
                            ->label('Показывать на сайте')
                            ->default(true)
                            ->live()
                            ->helperText('Включите чтобы показывать товар на сайте')
                            ->columnSpan(6),
                        Forms\Components\Placeholder::make('created_at_display')
                            ->label('Дата создания')
                            ->content(function ($record) {
                                if ($record && $record->created_at) {
                                    return $record->created_at->format('d.m.Y H:i');
                                }
                                return now()->format('d.m.Y H:i');
                            })
                            ->columnSpan(6),
                        Forms\Components\Select::make('availability')
                            ->label('Статус наличия')
                            ->options([
                                7 => 'В наличии',
                                5 => 'Продан',
                                10 => 'Скоро в продаже',
                                8 => 'Под заказ',
                                9 => 'Забронировано',
                                11 => 'Под реставрацию',
                            ])
                            ->default(7)
                            ->disablePlaceholderSelection()
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                if ((int) $state === 9) {
                                    $set('booked_at', now()->toDateString());
                                    if (empty($get('booked_expire'))) {
                                        $set('booked_expire', now()->addDays(4)->toDateString());
                                    }
                                } else {
                                    $set('booked_by', null);
                                    $set('booked_at', null);
                                    $set('booked_expire', null);
                                }
                            })
                            ->extraAttributes([
                                'class' => 'font-bold',
                                'x-on:change' => 'window.dispatchEvent(new CustomEvent("availability-changed", { detail: $event.target.value }))',
                            ])
                            ->columnSpan(12),
                        Forms\Components\Group::make([
                        Forms\Components\Select::make('booked_by')
                            ->label('Менеджер брони')
                            ->options($managerOptions)
                            ->searchable()
                            ->preload()
                            ->helperText('Выберите менеджера, который забронировал товар')
                            ->columnSpan(12),
                        Forms\Components\DatePicker::make('booked_at')
                            ->label('Дата бронирования')
                            ->displayFormat('d.m.Y')
                            ->extraAttributes(['class' => 'font-bold'])
                            ->columnSpan(12),
                        Forms\Components\DateTimePicker::make('booked_expire')
                            ->label('Бронь истекает')
                            ->seconds(false)
                            ->native(false)
                            ->displayFormat('d.m.Y H:i')
                            ->extraAttributes(['class' => 'font-bold'])
                            ->columnSpan(12),
                        ])
                            ->extraAttributes(fn ($record) => [
                                'x-data' => '{ show: ' . ($record && (int)$record->availability === 9 ? 'true' : 'false') . ' }',
                                'x-init' => 'window.addEventListener("availability-changed", (e) => { show = e.detail == 9 })',
                                'x-show' => 'show',
                                'x-cloak' => '',
                            ])
                            ->columns(12)
                            ->columnSpan(12),
                    ])
                        ->columns(12)
                        ->columnSpan(['lg' => 8]),
                    Forms\Components\Group::make([
                        CroppableFileUpload::make('avatar_upload')
                            ->label('Главное изображение')
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/jpg', 'image/webp'])
                            ->maxSize(5120)
                            ->imagePreviewHeight(150)
                            ->enableCropping(true)
                            ->cropAspectRatio('auto')
                            ->helperText('Макс. 5МБ. Кропинг + watermark при загрузке.'),
                        Forms\Components\ViewField::make('avatar_preview')
                            ->label('')
                            ->view('filament.forms.components.image-preview-delete')
                            ->visible(fn ($get) => !empty($get('avatar'))),
                        Forms\Components\Hidden::make('avatar')
                            ->default('')
                            ->live(),
                        Forms\Components\Hidden::make('avatar_sizes')
                            ->default('')
                            ->live()
                            ->extraAttributes(['data-avatar-sizes-input' => 'true']),
                        Forms\Components\Hidden::make('delete_avatar')
                            ->default('0')
                            ->live(),
                        Forms\Components\ViewField::make('images_manager')
                            ->label('')
                            ->view('filament.forms.components.gallery-manager')
                            ->visible(fn ($get) => !empty($get('images'))),
                        CroppableFileUpload::make('gallery_upload')
                            ->label('Добавить фото в галерею')
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/jpg', 'image/webp'])
                            ->multiple()
                            ->reorderable()
                            ->maxSize(5120)
                            ->maxFiles(20)
                            ->imagePreviewHeight(100)
                            ->enableCropping(false)
                            ->cropAspectRatio('auto')
                            ->default([])
                            ->helperText('До 20 фото. Загрузка без кропа, watermark автоматически. Кроп — по кнопке ✂️'),
                        Forms\Components\Hidden::make('images_to_delete')
                            ->default('[]')
                            ->live(),
                        Forms\Components\Textarea::make('images')
                            ->label('Галерея (JSON)')
                            ->rows(2)
                            ->live(onBlur: true)
                            ->extraAttributes(['class' => 'font-bold', 'style' => 'font-size: 11px;']),
                        Forms\Components\TextInput::make('video')
                            ->label('Видео (URL)')
                            ->maxLength(3000)
                            ->extraInputAttributes(['class' => 'font-bold']),
                    ])
                        ->columnSpan(['lg' => 4]),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(null)
            ->modifyQueryUsing(function (Builder $query) {
                return $query
                    ->select([
                        'id', 'name', 'model', 'avatar', 'avatar_sizes', 'images',
                        'original_avatar', 'original_images',
                        'price', 'special', 'availability', 'online', 'status',
                        'city_id', 'booked_by', 'booked_at',
                        'arrived_at', 'created_at', 'updated_at', 'priority', 'comment'
                    ])
                    ->with([
                        'bookingManager:id,name,phone',
                        'categories:id,name',
                        'materials:id,name',
                        'city:id,name',
                    ]);
            })
            ->columns([
                Tables\Columns\ImageColumn::make('main_image')
                    ->label('Фото')
                    ->width(80)
                    ->height(100)
                    ->url(null)
                    ->action(null)
                    ->extraImgAttributes([
                        'style' => 'object-fit: contain; width: 80px; height: 100px; border-radius: 4px; background: #f5f5f5;',
                    ])
                    ->extraAttributes([
                        'class' => 'product-image-preview',
                        'data-default-size' => '100',
                    ]),

                Tables\Columns\TextColumn::make('name')
                    ->label('Название')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $search = trim($search);
                        if (strlen($search) < 2) {
                            return $query;
                        }
                        try {
                            $words = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY);
                            $searchTerm = '+' . implode('* +', array_map(fn($w) => preg_replace('/[^\p{L}\p{N}]/u', '', $w), $words)) . '*';
                            return $query->whereRaw(
                                "MATCH(name, model) AGAINST(? IN BOOLEAN MODE)",
                                [$searchTerm]
                            );
                        } catch (\Exception $e) {
                            return $query->where(function ($q) use ($search) {
                                $q->where('name', 'LIKE', "%{$search}%")
                                  ->orWhere('model', 'LIKE', "%{$search}%");
                            });
                        }
                    })
                    ->sortable()
                    ->limit(50)
                    ->description(fn ($record) => $record->model ? 'Арт: ' . $record->model : null),

                Tables\Columns\TextColumn::make('categories.name')
                    ->label('Категории')
                    ->badge()
                    ->wrap()
                    ->width('220px'),

                Tables\Columns\TextColumn::make('materials.name')
                    ->label('Материалы')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->getStateUsing(fn ($record) => $record->relationLoaded('materials') ? $record->materials->pluck('name') : []),

                Tables\Columns\TextColumn::make('price')
                    ->label('Цена')
                    ->money('RUB')
                    ->sortable()
                    ->width('120px')
                    ->url(fn ($record) => static::getUrl('edit', ['record' => $record]))
                    ->openUrlInNewTab(false),

                Tables\Columns\TextColumn::make('special')
                    ->label('Спец. цена')
                    ->money('RUB')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\BadgeColumn::make('availability')
                    ->label('Статус')
                    ->formatStateUsing(fn (int $state): string => match ($state) {
                        7 => 'В наличии',
                        5 => 'Продан',
                        10 => 'Скоро',
                        8 => 'Под заказ',
                        9 => 'Забронировано',
                        11 => 'Реставрация',
                        default => 'Неизвестно',
                    })
                    ->colors([
                        'success' => 7,
                        'danger' => 5,
                        'warning' => fn ($state) => in_array($state, [10, 8, 9, 11]),
                    ])
                    ->width('130px')
                    ->url(fn ($record) => static::getUrl('edit', ['record' => $record]))
                    ->openUrlInNewTab(false),

                Tables\Columns\TextColumn::make('bookingManager.name')
                    ->label('Менеджер брони')
                    ->description(fn ($record) => $record->bookingManager ? $record->bookingManager->phone : null)
                    ->placeholder('—')
                    ->width('200px'),

                Tables\Columns\TextColumn::make('booked_at')
                    ->label('Дата брони')
                    ->date('d.m.Y')
                    ->sortable()
                    ->placeholder('—')
                    ->width('120px'),

                Tables\Columns\TextColumn::make('city.name')
                    ->label('Город')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->width('110px'),

                Tables\Columns\TextColumn::make('country.name')
                    ->label('Страна')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('priority')
                    ->label('Приоритет')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\IconColumn::make('is_hit')
                    ->label('🔥 Хит')
                    ->boolean()
                    ->trueIcon('heroicon-o-fire')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('warning')
                    ->falseColor('gray')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('views_total')
                    ->label('Просмотры (всего)')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('views_6m')
                    ->label('Просмотры (6 мес.)')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('arrived_at')
                    ->label('Дата поступления')
                    ->sortable()
                    ->state(function ($record) {
                        return $record->arrived_at ?? $record->created_at;
                    })
                    ->date('d.m.Y')
                    ->placeholder('—')
                    ->width('120px'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Создан')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Обновлен')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('availability')
                    ->label('Статус наличия')
                    ->options([
                        7 => 'В наличии',
                        5 => 'Продан',
                        10 => 'Скоро в продаже',
                        8 => 'Под заказ',
                        9 => 'Забронировано',
                        11 => 'Под реставрацию',
                    ])
                    ->multiple(),
                Tables\Filters\SelectFilter::make('booked_by')
                    ->label('Менеджер брони')
                    ->options(fn () => static::getBookingManagerOptions())
                    ->multiple(),
                Tables\Filters\SelectFilter::make('categories')
                    ->label('Категории')
                    ->options(fn () => static::getCategoryOptions())
                    ->query(function (Builder $query, array $data): Builder {
                        if (empty($data['values'])) {
                            return $query;
                        }
                        return $query->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $data['values']));
                    })
                    ->multiple(),
                Tables\Filters\SelectFilter::make('city_id')
                    ->label('Город')
                    ->options(fn () => static::getCityOptions())
                    ->multiple(),
                Tables\Filters\Filter::make('price_min')
                    ->label('Цена')
                    ->form([
                        Forms\Components\TextInput::make('value')
                            ->numeric()
                            ->label('Цена')
                            ->placeholder('Введите сумму'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if (!$value) {
                            return $query;
                        }
                        return $query->where('price', '>=', $value);
                    }),
                Tables\Filters\SelectFilter::make('online')
                    ->label('Показывать на сайте')
                    ->options([
                        1 => 'Показывать',
                        0 => 'Скрыто',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if ($value === null) {
                            return $query;
                        }
                        return $query->where('online', (bool) $value);
                    }),
                Tables\Filters\TernaryFilter::make('is_hit')
                    ->label('🔥 Только хиты')
                    ->trueLabel('Хиты')
                    ->falseLabel('Не хиты')
                    ->placeholder('Все товары'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('download_photos')
                    ->label('Скачать фото')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->action(function ($records) {
                        $ids = $records->pluck('id')->values()->toArray();
                        if (empty($ids)) {
                            return;
                        }

                        $idsParam = implode(',', $ids);

                        return redirect()->route('admin.download.product.originals.zip', [
                            'ids' => $idsParam,
                        ]);
                    }),

                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('mark_as_sold')
                        ->label('Отметить как проданные')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->successNotificationTitle('Отмечено как проданные')
                        ->action(function ($records) {
                            $records->each(fn ($record) => $record->update(['availability' => 5]));
                        }),

                    Tables\Actions\BulkAction::make('mark_as_available')
                        ->label('Отметить как в наличии')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->successNotificationTitle('Отмечено как в наличии')
                        ->action(function ($records) {
                            $records->each(fn ($record) => $record->update([
                                'availability' => 7,
                                'booked_by' => null,
                                'booked_at' => null,
                                'booked_expire' => null,
                            ]));
                        }),

                    Tables\Actions\BulkAction::make('show_online')
                        ->label('Показать на сайте')
                        ->icon('heroicon-o-eye')
                        ->color('success')
                        ->successNotificationTitle('Товары показаны на сайте')
                        ->action(function ($records) {
                            $records->each(fn ($record) => $record->update(['online' => true]));
                        }),

                    Tables\Actions\BulkAction::make('hide_online')
                        ->label('Скрыть с сайта')
                        ->icon('heroicon-o-eye-slash')
                        ->color('danger')
                        ->successNotificationTitle('Товары скрыты с сайта')
                        ->action(function ($records) {
                            $records->each(fn ($record) => $record->update(['online' => false]));
                        }),
                ]),
            ])
            ->defaultSort('id', 'desc')
            ->persistFiltersInSession(false)
            ->persistSearchInSession(false)
            ->persistSortInSession(false)
            ->poll(null)
            ->deferLoading()
            ->searchDebounce('300ms');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOldProducts::route('/'),
            'create' => Pages\CreateOldProduct::route('/create'),
            'edit' => Pages\EditOldProduct::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        // Eager loading вынесен в modifyQueryUsing (table) и form
        // Здесь не дублируем, чтобы не замедлять запросы
        return parent::getEloquentQuery();
    }

    public static function getNavigationBadge(): ?string
    {
        return null;
    }

    protected static function getCategoryOptions(): array
    {
        if (static::$categoryOptionsCache === null) {
            static::$categoryOptionsCache = Cache::remember(
                'fil_cat_v3',
                86400,
                fn () => OldCategory::query()->orderBy('name')->pluck('name', 'id')->toArray()
            );
        }
        return static::$categoryOptionsCache;
    }

    protected static function getStyleOptions(): array
    {
        if (static::$styleOptionsCache === null) {
            static::$styleOptionsCache = Cache::remember(
                'fil_sty_v3',
                86400,
                fn () => OldStyle::query()->orderBy('name')->pluck('name', 'id')->toArray()
            );
        }
        return static::$styleOptionsCache;
    }

    protected static function getMaterialOptions(): array
    {
        if (static::$materialOptionsCache === null) {
            static::$materialOptionsCache = Cache::remember(
                'fil_mat_v3',
                86400,
                fn () => Material::query()->orderBy('name')->pluck('name', 'id')->toArray()
            );
        }
        return static::$materialOptionsCache;
    }

    protected static function getCityOptions(): array
    {
        if (static::$cityOptionsCache === null) {
            static::$cityOptionsCache = Cache::remember(
                'fil_cit_v3',
                86400,
                fn () => OldCity::query()->where('name', '!=', 'Санкт-Петербург')->orderBy('name')->pluck('name', 'id')->toArray()
            );
        }
        return static::$cityOptionsCache;
    }

    protected static function getCountryOptions(): array
    {
        if (static::$countryOptionsCache === null) {
            static::$countryOptionsCache = Cache::remember(
                'fil_cou_v3',
                86400,
                fn () => OldCountry::query()->orderBy('name')->pluck('name', 'id')->toArray()
            );
        }
        return static::$countryOptionsCache;
    }

    protected static function getBookingManagerOptions(): array
    {
        if (static::$bookingManagerOptionsCache === null) {
            static::$bookingManagerOptionsCache = Cache::remember(
                'fil_mgr_v3',
                86400,
                fn () => BookingManager::query()->ordered()->pluck('name', 'id')->toArray()
            );
        }
        return static::$bookingManagerOptionsCache;
    }
}
