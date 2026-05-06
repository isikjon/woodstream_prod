<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">
                Фильтры экспорта заявок
            </x-slot>
            <x-slot name="description">
                Выберите параметры для экспорта заявок клиентов
            </x-slot>

            <form wire:submit="export">
                {{ $this->form }}
                
                <div class="mt-6 flex items-center gap-4">
                    <x-filament::button type="submit" size="lg" icon="heroicon-o-arrow-down-tray" color="warning">
                        Скачать XLSX
                    </x-filament::button>
                    
                    <div class="text-sm text-gray-500 dark:text-gray-400" wire:loading.remove>
                        Найдено заявок: <span class="font-bold text-warning-600">{{ $this->getRequestsCount() }}</span>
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
                    <li><strong>№</strong> — номер заявки</li>
                    <li><strong>Имя клиента</strong> — имя из профиля клиента</li>
                    <li><strong>Телефон</strong> — телефон клиента</li>
                    <li><strong>Товар</strong> — название товара</li>
                    <li><strong>Артикул</strong> — артикул товара</li>
                    <li><strong>Цена</strong> — цена товара в рублях</li>
                    <li><strong>Статус</strong> — статус заявки</li>
                    <li><strong>Менеджер</strong> — назначенный менеджер</li>
                    <li><strong>Описание заявки</strong> — текст заявки</li>
                    <li><strong>Дата</strong> — дата создания заявки</li>
                </ul>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>

