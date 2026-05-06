<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReviewResource\Pages;
use App\Filament\Resources\ReviewResource\RelationManagers;
use App\Models\Review;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static ?string $slug = 'reviews';

    protected static ?string $navigationIcon = 'heroicon-o-star';
    protected static ?string $navigationLabel = 'Отзывы';
    protected static ?string $modelLabel = 'Отзыв';
    protected static ?string $pluralModelLabel = 'Отзывы';
    protected static ?string $navigationGroup = 'Контент';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Имя')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set, $get) {
                                if (!$state) return;
                                if (!$get('slug')) {
                                    $slug = \Str::slug($state);
                                    $set('slug', $slug);
                                }
                            })
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(Review::class, 'slug', ignoreRecord: true)
                            ->columnSpan(1),
                    ]),
                
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\TextInput::make('type')
                            ->label('Тип')
                            ->default('feedback')
                            ->disabled()
                            ->dehydrated()
                            ->columnSpan(1),
                        Forms\Components\Toggle::make('status')
                            ->label('Опубликован')
                            ->default(true)
                            ->columnSpan(1),
                    ]),
                
                Forms\Components\Placeholder::make('current_image')
                    ->label('Текущее изображение')
                    ->content(function ($record) {
                        if (!$record || !$record->image) {
                            return new \Illuminate\Support\HtmlString('<div class="p-4 bg-gray-100 dark:bg-gray-800 rounded text-gray-600 dark:text-gray-400">Изображение отсутствует</div>');
                        }
                        
                        $imageUrl = $record->image_url ?? '';
                        
                        return new \Illuminate\Support\HtmlString('
                            <div class="rounded-lg border border-gray-300 dark:border-gray-700 p-4 bg-white dark:bg-gray-800">
                                <a href="' . htmlspecialchars($imageUrl) . '" target="_blank">
                                    <img src="' . htmlspecialchars($imageUrl) . '" alt="' . htmlspecialchars($record->name ?? '') . '" class="max-w-full h-auto rounded-lg shadow-md" style="max-height: 400px; max-width: 500px; object-fit: contain;">
                                </a>
                            </div>
                        ');
                    })
                    ->columnSpanFull(),
                
                Forms\Components\FileUpload::make('image')
                    ->label('Загрузить новое изображение')
                    ->image()
                    ->directory('images/uploads')
                    ->disk('public_images')
                    ->visibility('public')
                    ->maxSize(10240)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/jpg', 'image/gif'])
                    ->imagePreviewHeight('250')
                    ->imageEditor()
                    ->imageEditorAspectRatios([
                        null,
                        '16:9',
                        '4:3',
                        '1:1',
                    ])
                    ->getUploadedFileNameForStorageUsing(function ($file) {
                        return uniqid() . '.' . $file->getClientOriginalExtension();
                    })
                    ->saveUploadedFileUsing(function ($file, $get, $record) {
                        $filename = uniqid() . '.' . $file->getClientOriginalExtension();
                        
                        if ($record && $record->image) {
                            $oldBasename = basename($record->image);
                            $oldPath = public_path('images/uploads/' . $oldBasename);
                            if (file_exists($oldPath)) {
                                @unlink($oldPath);
                            }
                        }
                        
                        $file->storeAs('images/uploads', $filename, 'public_images');
                        return 'images/uploads/' . $filename;
                    })
                    ->deleteUploadedFileUsing(function ($file, $record) {
                        if ($record && $record->image) {
                            $basename = basename($record->image);
                            $path = public_path('images/uploads/' . $basename);
                            if (file_exists($path)) {
                                @unlink($path);
                            }
                        }
                    })
                    ->dehydrated(true)
                    ->helperText(fn ($record) => $record && $record->image_url 
                        ? 'Текущее изображение отображается выше с абсолютным URL. Вы можете загрузить новое изображение ниже.'
                        : 'Загрузите изображение отзыва')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('Изображение')
                    ->getStateUsing(fn ($record) => $record->image_url)
                    ->square()
                    ->size(60),
                Tables\Columns\TextColumn::make('name')
                    ->label('Имя')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('text')
                    ->label('Текст')
                    ->limit(50)
                    ->searchable(),
                Tables\Columns\TextColumn::make('status_label')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Опубликован' => 'success',
                        'На модерации' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\IconColumn::make('status')
                    ->label('Активен')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Создан')
                    ->formatStateUsing(fn ($state) => $state ? \Carbon\Carbon::parse($state)->format('d.m.Y H:i') : '')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('status')
                    ->label('Статус')
                    ->placeholder('Все')
                    ->trueLabel('Опубликованные')
                    ->falseLabel('На модерации')
                    ->native(false),
            ])
            ->actions([
                Tables\Actions\Action::make('publish')
                    ->label('Опубликовать')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => !$record->status)
                    ->action(fn ($record) => $record->update(['status' => true])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10)
            ->defaultSort('created_at', 'desc')
            ->poll(null)
            ->deferLoading()
            ->persistSortInSession(false)
            ->persistSearchInSession(false)
            ->persistFiltersInSession(false);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->select(['id','name','slug','text','image','tags','type','status','order','created_at','updated_at']);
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
            'index' => Pages\ListReviews::route('/'),
            'create' => Pages\CreateReview::route('/create'),
            'edit' => Pages\EditReview::route('/{record}/edit'),
        ];
    }
}
