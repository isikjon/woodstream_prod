<x-filament-panels::page wire:poll.5s="refreshChat">
    {{ $this->infolist }}
    
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center justify-between">
                <span>Сообщения</span>
                <span class="text-xs text-gray-400">Обновляется автоматически</span>
            </div>
        </x-slot>
        
        <div class="chat-messages-container" id="chat-messages" style="max-height: 500px; overflow-y: auto; padding: 1rem; background: #f9fafb; border-radius: 0.5rem;">
            @forelse($this->getMessages() as $message)
                <div class="chat-message mb-4 {{ $message->sender_type === 'visitor' ? 'text-left' : ($message->sender_type === 'manager' ? 'text-right' : 'text-center') }}">
                    @if($message->sender_type === 'system')
                        <div class="inline-block px-4 py-2 bg-gray-200 dark:bg-gray-700 rounded-lg text-sm text-gray-600 dark:text-gray-300">
                            {{ $message->message }}
                            <span class="block text-xs text-gray-400 mt-1">{{ $message->created_at->format('d.m.Y H:i') }}</span>
                        </div>
                    @else
                        <div class="inline-block max-w-[80%] {{ $message->sender_type === 'visitor' ? 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700' : 'bg-primary-500 text-white' }} rounded-lg px-4 py-2 shadow-sm">
                            @if($message->sender_type === 'manager' && $message->manager)
                                <div class="text-xs {{ $message->sender_type === 'manager' ? 'text-primary-100' : 'text-gray-500' }} mb-1 font-medium">
                                    {{ $message->manager->name }}
                                </div>
                            @endif
                            <div class="{{ $message->sender_type === 'visitor' ? 'text-gray-900 dark:text-white' : '' }}">
                                {{ $message->message }}
                            </div>
                            @if($message->attachments->count() > 0)
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach($message->attachments as $attachment)
                                        @if($attachment->type === 'image')
                                            <a href="{{ $attachment->url }}" target="_blank" class="block">
                                                <img src="{{ $attachment->thumbnail_url ?? $attachment->url }}" alt="{{ $attachment->original_name }}" class="max-w-32 max-h-32 rounded">
                                            </a>
                                        @else
                                            <a href="{{ $attachment->url }}" target="_blank" class="flex items-center gap-2 px-3 py-1 bg-white/20 rounded text-sm">
                                                <x-heroicon-o-document class="w-4 h-4" />
                                                {{ $attachment->original_name }}
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                            <div class="text-xs {{ $message->sender_type === 'visitor' ? 'text-gray-400' : 'text-primary-100' }} mt-1 space-y-1">
                                <div>{{ $message->created_at->format('H:i') }}</div>
                                @if($message->sender_type === 'manager')
                                    <div class="inline-flex items-center gap-1 {{ $message->is_read ? 'text-emerald-200' : 'text-primary-100' }}">
                                        <span class="inline-block w-2 h-2 rounded-full bg-emerald-300"></span>
                                        <span>{{ $message->is_read ? 'Прочитано' : 'Доставлено' }} {{ ($message->is_read ? ($message->read_at ?? $message->created_at) : $message->created_at)->format('H:i') }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <div class="text-center text-gray-500 py-8">
                    Сообщений пока нет
                </div>
            @endforelse
        </div>
        
        @if($this->record->status !== 'closed')
            <div class="mt-4 space-y-3">
                <div class="flex gap-2 items-center">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap">Ответить от имени:</label>
                    <select wire:model="selectedManagerId" class="block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 shadow-sm text-sm">
                        <option value="">-- Выберите менеджера --</option>
                        @foreach($this->getManagers() as $manager)
                            <option value="{{ $manager->id }}">{{ $manager->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <x-filament::input.wrapper class="flex-1">
                        <x-filament::input
                            type="text"
                            wire:model="newMessage"
                            wire:keydown.enter="sendMessage"
                            placeholder="Введите сообщение..."
                        />
                    </x-filament::input.wrapper>
                    <x-filament::button wire:click="sendMessage" icon="heroicon-o-paper-airplane">
                        Отправить
                    </x-filament::button>
                </div>
            </div>
        @else
            <div class="mt-4 p-4 bg-gray-100 dark:bg-gray-800 rounded-lg text-center text-gray-500">
                Чат закрыт
            </div>
        @endif
    </x-filament::section>
    
    <script>
        document.addEventListener('livewire:initialized', () => {
            const scrollToBottom = () => {
                const container = document.getElementById('chat-messages');
                if (container) {
                    container.scrollTop = container.scrollHeight;
                }
            };
            scrollToBottom();
            Livewire.hook('morph.updated', () => scrollToBottom());
        });
    </script>
</x-filament-panels::page>
