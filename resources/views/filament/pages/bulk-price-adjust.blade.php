<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">
                Бэкап перед изменениями
            </x-slot>
            <x-slot name="description">
                Выполните резервную копию базы перед массовыми правками
            </x-slot>
            <div class="space-y-3">
                <div class="flex items-center gap-3">
                    <x-filament::button type="button" color="primary" wire:click="backup" wire:loading.attr="disabled">
                        Создать бэкап
                    </x-filament::button>
                    <div wire:loading class="text-sm text-gray-500">
                        <x-filament::loading-indicator class="h-5 w-5" />
                    </div>
                </div>
                @if($lastBackup)
                    <div class="text-sm text-gray-700">
                        Последний бэкап: <span class="font-semibold">{{ $lastBackup }}</span>
                    </div>
                @endif
                @if($backupError)
                    <div class="text-sm text-red-600">
                        {{ $backupError }}
                    </div>
                @endif
                <div class="text-xs text-gray-500">
                    Файл сохраняется в storage/app/backups/woodstream/.
                </div>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">
                Настройка и применение
            </x-slot>
            <x-slot name="description">
                Предпросмотр и применение процента к выбранным товарам
            </x-slot>
            <form wire:submit.prevent="apply">
                {{ $this->form }}
                <div class="mt-6 flex flex-col md:flex-row md:items-center gap-3">
                    <x-filament::button type="submit" color="primary">
                        Применить и сохранить снапшот
                    </x-filament::button>
                    @if($affected !== null)
                        <div class="text-sm text-gray-600">
                            Затронуто товаров: <span class="font-semibold">{{ $affected }}</span>
                        </div>
                    @endif
                </div>
            </form>
        </x-filament::section>

        @if($showPreviewModal)
            <div class="fixed inset-0 z-50 flex items-start justify-center bg-black/50 px-4 py-10">
                <div class="w-full max-w-6xl rounded-lg bg-white shadow-xl">
                    <div class="flex items-center justify-between border-b px-4 py-3">
                        <div class="text-lg font-semibold">
                            Предпросмотр ({{ count($preview) }} шт.)
                        </div>
                        <button class="text-sm text-gray-500 hover:text-gray-700" wire:click="$set('showPreviewModal', false)">Закрыть</button>
                    </div>
                    <div class="max-h-[70vh] overflow-auto px-4 py-3">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b bg-gray-50">
                                    <th class="px-3 py-2 text-left">Фото</th>
                                    <th class="px-3 py-2 text-left">ID</th>
                                    <th class="px-3 py-2 text-left">Артикул</th>
                                    <th class="px-3 py-2 text-left">Статус</th>
                                    <th class="px-3 py-2 text-left">Было</th>
                                    <th class="px-3 py-2 text-left">Станет</th>
                                    <th class="px-3 py-2 text-left">Δ %</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($preview as $row)
                                    <tr class="border-b">
                                        <td class="px-3 py-2">
                                            <div class="h-12 w-12 overflow-hidden rounded bg-gray-100">
                                                <img src="{{ $row['image'] }}" alt="" class="h-full w-full object-cover">
                                            </div>
                                        </td>
                                        <td class="px-3 py-2 font-semibold">{{ $row['id'] }}</td>
                                        <td class="px-3 py-2">{{ $row['model'] }}</td>
                                        <td class="px-3 py-2">{{ $row['status'] }}</td>
                                        <td class="px-3 py-2">
                                            <div>{{ number_format($row['price_before'], 0, ',', ' ') }} ₽</div>
                                            @if($row['special_before'])
                                                <div class="text-xs text-gray-500">Спец: {{ number_format($row['special_before'], 0, ',', ' ') }} ₽</div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            <div class="font-semibold text-primary-600">{{ number_format($row['price_after'], 0, ',', ' ') }} ₽</div>
                                            @if($row['special_after'])
                                                <div class="text-xs text-primary-600">Спец: {{ number_format($row['special_after'], 0, ',', ' ') }} ₽</div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            {{ number_format($data['percent'] ?? 0, 2, ',', ' ') }}%
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <x-filament::section>
            <x-slot name="heading">
                Откат изменений
            </x-slot>
            <div class="flex flex-col gap-3 md:flex-row md:items-center">
                <x-filament::input.wrapper class="md:w-64">
                    <x-filament::input.select wire:model="selectedSnapshot">
                        <option value="">Выберите снапшот</option>
                        @foreach($recentSnapshots as $snap)
                            <option value="{{ $snap['id'] }}">#{{ $snap['id'] }} • {{ $snap['percent'] }}% • {{ $snap['affected_count'] }} шт • {{ $snap['status'] }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
                <x-filament::button color="danger" wire:click="rollback" wire:loading.attr="disabled">
                    Откатить выбранный
                </x-filament::button>
                <div wire:loading class="text-sm text-gray-500">
                    <x-filament::loading-indicator class="h-5 w-5" />
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>

