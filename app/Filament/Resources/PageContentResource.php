<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PageContentResource\Pages;
use App\Models\PageContent;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PageContentResource extends Resource
{
    protected static ?string $model = PageContent::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    
    protected static ?string $navigationLabel = 'Тексты страниц';
    
    protected static ?string $modelLabel = 'Текст страницы';
    
    protected static ?string $pluralModelLabel = 'Тексты страниц';
    
    protected static ?string $navigationGroup = 'Контент';
    
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Основная информация')
                    ->schema([
                        Forms\Components\Select::make('page')
                            ->label('Страница')
                            ->options([
                                'home' => 'Главная',
                                'about' => 'О нас',
                                'contacts' => 'Контакты',
                                'catalog' => 'Каталог',
                                'delivery' => 'Доставка',
                                'order' => 'Оформление заказа',
                                'repair' => 'Реставрация',
                                'designers' => 'Дизайнерам',
                                'reviews' => 'Отзывы',
                                'blog' => 'Блог',
                                'footer' => 'Подвал сайта',
                                'header' => 'Шапка сайта',
                                'common' => 'Общие',
                                'oferta_prodazha' => 'Оферта продажа',
                                'oferta_remont' => 'Оферта ремонт',
                            ])
                            ->required()
                            ->searchable(),
                        
                        Forms\Components\TextInput::make('key')
                            ->label('Ключ')
                            ->helperText('Уникальный идентификатор (латиница, цифры, подчёркивание)')
                            ->required()
                            ->maxLength(100)
                            ->alphaDash(),
                        
                        Forms\Components\TextInput::make('label')
                            ->label('Название')
                            ->helperText('Понятное название для админки')
                            ->required()
                            ->maxLength(255),
                        
                        Forms\Components\Select::make('group')
                            ->label('Группа')
                            ->options([
                                'hero' => 'Hero-секция',
                                'about' => 'О компании',
                                'info' => 'Информация',
                                'contacts' => 'Контакты',
                                'address' => 'Адрес',
                                'requisites' => 'Реквизиты',
                                'payment' => 'Оплата',
                                'seo' => 'SEO',
                                'faq' => 'FAQ',
                                'other' => 'Прочее',
                            ])
                            ->searchable(),
                        
                        Forms\Components\TextInput::make('order')
                            ->label('Порядок сортировки')
                            ->numeric()
                            ->default(0),
                    ])->columns(2),
                
                Forms\Components\Section::make('Контент')
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label('Тип контента')
                            ->options([
                                'text' => 'Текст (одна строка)',
                                'textarea' => 'Текст (многострочный)',
                                'html' => 'HTML',
                                'image' => 'Изображение (URL)',
                                'url' => 'Ссылка',
                            ])
                            ->required()
                            ->live()
                            ->default('text'),
                        
                        Forms\Components\TextInput::make('value')
                            ->label('Значение')
                            ->required()
                            ->maxLength(65535)
                            ->visible(fn (Forms\Get $get) => $get('type') === 'text' || $get('type') === 'url' || $get('type') === 'image'),
                        
                        Forms\Components\Textarea::make('value')
                            ->label('Значение')
                            ->required()
                            ->rows(5)
                            ->visible(fn (Forms\Get $get) => $get('type') === 'textarea'),
                        
                        Forms\Components\RichEditor::make('value')
                            ->label('Значение')
                            ->required()
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'underline',
                                'link',
                                'bulletList',
                                'orderedList',
                                'h2',
                                'h3',
                                'undo',
                                'redo',
                            ])
                            ->visible(fn (Forms\Get $get) => $get('type') === 'html'),
                        
                        Forms\Components\Textarea::make('description')
                            ->label('Описание')
                            ->helperText('Комментарий для других администраторов')
                            ->rows(2),
                    ]),
                
                Forms\Components\Section::make('Настройки')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label('Активно')
                            ->default(true),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID'),
                
                Tables\Columns\TextColumn::make('page')
                    ->label('Страница'),
                
                Tables\Columns\TextColumn::make('label')
                    ->label('Название'),
                
                Tables\Columns\TextColumn::make('key')
                    ->label('Ключ'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('page')
                    ->label('Страница')
                    ->options([
                        'home' => 'Главная',
                        'about' => 'О нас',
                        'contacts' => 'Контакты',
                        'order' => 'Оформление заказа',
                        'delivery' => 'Доставка',
                        'designers' => 'Дизайнерам',
                        'repair' => 'Реставрация',
                        'footer' => 'Подвал',
                        'header' => 'Шапка',
                        'oferta_prodazha' => 'Оферта продажа',
                        'oferta_remont' => 'Оферта ремонт',
                    ]),
                
                Tables\Filters\SelectFilter::make('group')
                    ->label('Группа')
                    ->options([
                        'hero' => 'Hero-секция',
                        'about' => 'О компании',
                        'contacts' => 'Контакты',
                        'seo' => 'SEO',
                    ]),
                
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Активно'),
            ])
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPageContents::route('/'),
            'create' => Pages\CreatePageContent::route('/create'),
            'edit' => Pages\EditPageContent::route('/{record}/edit'),
        ];
    }
}

