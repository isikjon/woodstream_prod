<x-filament-panels::page>
    <div class="space-y-6">
        @php
            $stats = $this->getStats();
        @endphp
        
        @foreach($stats as $stat)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold mb-4">{{ $stat['manager']->name }}</h3>
                
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Всего чатов</div>
                        <div class="text-2xl font-bold">{{ $stat['total_chats'] }}</div>
                    </div>
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Уникальных клиентов</div>
                        <div class="text-2xl font-bold">{{ $stat['unique_clients'] }}</div>
                    </div>
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Сообщений отправлено</div>
                        <div class="text-2xl font-bold">{{ $stat['manager_messages'] }}</div>
                    </div>
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Среднее время ответа</div>
                        <div class="text-2xl font-bold">{{ $stat['avg_response_time'] ? $stat['avg_response_time'] . ' мин' : '—' }}</div>
                    </div>
                </div>
                
                <div class="mt-4 grid grid-cols-3 gap-4">
                    <div class="bg-green-50 dark:bg-green-900/20 rounded p-3">
                        <div class="text-sm text-green-600 dark:text-green-400">Активные</div>
                        <div class="text-xl font-bold text-green-700 dark:text-green-300">{{ $stat['active_chats'] }}</div>
                    </div>
                    <div class="bg-yellow-50 dark:bg-yellow-900/20 rounded p-3">
                        <div class="text-sm text-yellow-600 dark:text-yellow-400">Ожидают</div>
                        <div class="text-xl font-bold text-yellow-700 dark:text-yellow-300">{{ $stat['waiting_chats'] }}</div>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-700 rounded p-3">
                        <div class="text-sm text-gray-600 dark:text-gray-400">Закрытые</div>
                        <div class="text-xl font-bold text-gray-700 dark:text-gray-300">{{ $stat['closed_chats'] }}</div>
                    </div>
                </div>
                
                <div class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                    <span class="inline-flex items-center">
                        @if($stat['manager']->telegram_chat_id)
                            <span class="text-green-600 dark:text-green-400">✓ Telegram подключен</span>
                        @else
                            <span class="text-gray-400">✗ Telegram не подключен</span>
                        @endif
                    </span>
                </div>
            </div>
        @endforeach
        
        @php
            $unassignedChats = \App\Models\ChatConversation::whereNull('duty_manager_id')
                ->whereIn('status', ['active', 'waiting'])
                ->count();
        @endphp
        
        @if($unassignedChats > 0)
            <div class="bg-yellow-50 dark:bg-yellow-900/20 rounded-lg shadow p-6 border border-yellow-200 dark:border-yellow-800">
                <h3 class="text-lg font-semibold mb-2 text-yellow-800 dark:text-yellow-200">Неназначенные чаты</h3>
                <div class="text-2xl font-bold text-yellow-900 dark:text-yellow-100">{{ $unassignedChats }}</div>
                <div class="text-sm text-yellow-700 dark:text-yellow-300 mt-2">Требуют назначения менеджера</div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
