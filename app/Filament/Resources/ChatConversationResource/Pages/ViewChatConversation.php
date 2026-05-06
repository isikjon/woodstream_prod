<?php

namespace App\Filament\Resources\ChatConversationResource\Pages;

use App\Filament\Resources\ChatConversationResource;
use App\Models\ChatMessage;
use App\Models\DutyManager;
use App\Services\ChatService;
use Filament\Actions;
use Filament\Forms;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\On;

class ViewChatConversation extends ViewRecord
{
    protected static string $resource = ChatConversationResource::class;

    protected static string $view = 'filament.resources.chat-conversation-resource.pages.view-chat-conversation';

    public ?string $newMessage = '';
    public ?int $selectedManagerId = null;

    #[On('refresh-chat')]
    public function refreshChat(): void
    {
        $this->record->refresh();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('assign')
                ->label('Назначить менеджера')
                ->icon('heroicon-o-user-plus')
                ->form([
                    Forms\Components\Select::make('duty_manager_id')
                        ->label('Менеджер')
                        ->options(DutyManager::active()->ordered()->pluck('name', 'id'))
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $this->record->update(['duty_manager_id' => $data['duty_manager_id']]);
                    $manager = DutyManager::find($data['duty_manager_id']);
                    
                    ChatMessage::create([
                        'conversation_id' => $this->record->id,
                        'sender_type' => 'system',
                        'message' => "Менеджер {$manager->name} присоединился к чату",
                        'is_read' => true,
                    ]);
                    
                    Notification::make()
                        ->title('Менеджер назначен')
                        ->success()
                        ->send();
                })
                ->hidden(fn () => $this->record->status === 'closed'),
            Actions\Action::make('close')
                ->label('Закрыть чат')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->action(function (): void {
                    $this->record->close();
                    
                    ChatMessage::create([
                        'conversation_id' => $this->record->id,
                        'sender_type' => 'system',
                        'message' => 'Чат завершён',
                        'is_read' => true,
                    ]);
                    
                    Notification::make()
                        ->title('Чат закрыт')
                        ->success()
                        ->send();
                })
                ->hidden(fn () => $this->record->status === 'closed'),
            Actions\EditAction::make(),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Components\Section::make('Информация о посетителе')
                    ->schema([
                        Components\TextEntry::make('visitor_name')
                            ->label('Имя')
                            ->default('Гость'),
                        Components\TextEntry::make('visitor_phone')
                            ->label('Телефон')
                            ->default('—')
                            ->copyable(),
                        Components\TextEntry::make('visitor_email')
                            ->label('Email')
                            ->default('—')
                            ->copyable(),
                        Components\TextEntry::make('product_name')
                            ->label('Товар')
                            ->default('—'),
                    ])->columns(4),
            ]);
    }

    public function getMessages()
    {
        return $this->record->messages()
            ->with(['manager', 'attachments'])
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function sendMessage(): void
    {
        if (empty(trim($this->newMessage))) {
            return;
        }

        $managerId = $this->selectedManagerId ?? $this->record->duty_manager_id;
        
        if (!$managerId) {
            Notification::make()
                ->title('Выберите менеджера')
                ->danger()
                ->send();
            return;
        }

        if (!$this->record->duty_manager_id) {
            $this->record->update(['duty_manager_id' => $managerId]);
        }

        $manager = DutyManager::find($managerId);
        if (!$manager) {
            Notification::make()
                ->title('Менеджер не найден')
                ->danger()
                ->send();
            return;
        }

        $this->chatService->sendManagerMessage(
            $this->record,
            $manager,
            $this->newMessage
        );
        Cache::forget("chat_{$this->record->id}_manager_typing");

        $this->newMessage = '';
        $this->record->refresh();
        
        Notification::make()
            ->title('Сообщение отправлено')
            ->success()
            ->send();
    }

    public function getManagers()
    {
        return DutyManager::active()->ordered()->get();
    }

    public function markAsRead(): void
    {
        $this->record->markAsRead();
    }

    public function updatedNewMessage($value): void
    {
        $value = trim((string) $value);
        if ($value === '') {
            return;
        }

        $managerId = $this->selectedManagerId ?? $this->record->duty_manager_id;
        if (!$managerId) {
            return;
        }

        $manager = DutyManager::find($managerId);
        if (!$manager) {
            return;
        }

        Cache::put("chat_{$this->record->id}_manager_typing", [
            'manager_id' => $manager->id,
            'name' => $manager->name,
        ], now()->addSeconds(5));
    }

    public function mount(int | string $record): void
    {
        parent::mount($record);
        $this->markAsRead();
        $this->selectedManagerId = $this->record->duty_manager_id;
    }
}
