<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">
                Фильтры экспорта
            </x-slot>
            <x-slot name="description">
                Выберите параметры для экспорта товаров
            </x-slot>

            <form wire:submit="export">
                {{ $this->form }}
                
                <div class="mt-6 flex items-center gap-4">
                    <x-filament::button type="submit" size="lg" icon="heroicon-o-arrow-down-tray">
                        Скачать XLSX
                    </x-filament::button>
                    
                    <div class="text-sm text-gray-500 dark:text-gray-400" wire:loading.remove>
                        Найдено товаров: <span class="font-bold text-primary-600">{{ $this->getProductsCount() }}</span>
                    </div>
                    
                    <div wire:loading class="text-sm text-gray-500">
                        <x-filament::loading-indicator class="h-5 w-5" />
                    </div>
                </div>
            </form>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">
                Информация об экспорте
            </x-slot>
            
            <div class="prose dark:prose-invert max-w-none">
                <p>Экспортируемые поля:</p>
                <ul>
                    <li><strong>Название товара</strong> — полное название</li>
                    <li><strong>Артикул</strong> — артикул товара</li>
                    <li><strong>Цена</strong> — цена в рублях</li>
                    <li><strong>Статус</strong> — статус наличия</li>
                    <li><strong>Город наличия</strong> — город, в котором находится товар</li>
                    <li><strong>Дата создания</strong> — дата и время создания</li>
                </ul>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
