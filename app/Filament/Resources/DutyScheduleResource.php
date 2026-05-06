<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DutyScheduleResource\Pages;
use App\Models\DutyManagerSchedule;
use App\Models\DutyManager;
use App\Services\DutyRosterService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class DutyScheduleResource extends Resource
{
    protected static ?string $model = DutyManagerSchedule::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';
    protected static ?string $navigationLabel = 'Дежурства';
    protected static ?string $modelLabel = 'Дежурство';
    protected static ?string $pluralModelLabel = 'Дежурства';
    protected static ?string $navigationGroup = 'Управление';
    protected static ?int $navigationSort = 11;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\DatePicker::make('duty_date')
                    ->label('Дата дежурства')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->default(now())
                    ->native(false)
                    ->displayFormat('d.m.Y')
                    ->disabled(fn ($context) => $context === 'edit')
                    ->helperText(fn ($context) => $context === 'edit' 
                        ? 'Для изменения даты используйте кнопку "Перестроить порядок дежурств"' 
                        : 'Выберите дату дежурства менеджера'),
                Forms\Components\Select::make('duty_manager_id')
                    ->label('Дежурный менеджер')
                    ->options(fn () => static::cachedDutyManagerOptions())
                    ->required()
                    ->searchable()
                    ->helperText('Выберите дежурного менеджера из списка'),
                Forms\Components\Toggle::make('is_current')
                    ->label('Текущее дежурство')
                    ->default(false)
                    ->helperText('Отметьте, если это текущий дежурный'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->take(5))
            ->columns([
                Tables\Columns\TextColumn::make('duty_date')
                    ->label('Дата дежурства')
                    ->formatStateUsing(function ($record) {
                        return $record->duty_date->format('d.m.Y') . ' ' . $record->dutyManager->name;
                    }),
                Tables\Columns\TextColumn::make('dutyManager.phone')
                    ->label('Телефон')
                    ->placeholder('Не указан')
                    ->copyable()
                    ->copyMessage('Скопировано!')
                    ->copyMessageDuration(1500),
                Tables\Columns\TextColumn::make('dutyManager.vk')
                    ->label('ВКонтакте')
                    ->placeholder('Не указан')
                    ->copyable()
                    ->copyMessage('Скопировано!')
                    ->copyMessageDuration(1500),
                Tables\Columns\TextColumn::make('dutyManager.instagram')
                    ->label('Instagram')
                    ->placeholder('Не указан')
                    ->copyable()
                    ->copyMessage('Скопировано!')
                    ->copyMessageDuration(1500),
                Tables\Columns\TextColumn::make('dutyManager.telegram')
                    ->label('Telegram')
                    ->placeholder('Не указан')
                    ->copyable()
                    ->copyMessage('Скопировано!')
                    ->copyMessageDuration(1500),
                Tables\Columns\IconColumn::make('is_current')
                    ->label('Текущий')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray'),
            ])
            ->emptyStateHeading('Нет дежурств')
            ->emptyStateDescription('Создайте первое дежурство для менеджера')
            ->emptyStateIcon('heroicon-o-calendar')
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->after(function ($record) {
                        app(DutyRosterService::class)->clearCache();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->after(function () {
                            app(DutyRosterService::class)->clearCache();
                        }),
                ]),
            ])
            ->defaultSort('duty_date', 'asc')
            ->paginated(false)
            ->poll(null)
            ->deferLoading()
            ->persistSortInSession(false)
            ->persistSearchInSession(false)
            ->persistFiltersInSession(false);
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()
            ->with('dutyManager:id,name,phone,vk,instagram,telegram')
            ->select(['id', 'duty_date', 'duty_manager_id', 'is_current', 'created_at'])
            ->whereDate('duty_date', '>=', now()->toDateString());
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
            'index' => Pages\ListDutySchedules::route('/'),
            'create' => Pages\CreateDutySchedule::route('/create'),
            'edit' => Pages\EditDutySchedule::route('/{record}/edit'),
        ];
    }

    protected static function cachedDutyManagerOptions(): array
    {
        return Cache::remember(
            'duty_manager_options',
            now()->addMinutes(60),
            fn () => DutyManager::active()->ordered()->pluck('name', 'id')->toArray()
        );
    }
}
