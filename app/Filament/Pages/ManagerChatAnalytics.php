<?php

namespace App\Filament\Pages;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\DutyManager;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class ManagerChatAnalytics extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static string $view = 'filament.pages.manager-chat-analytics';

    protected static ?string $navigationLabel = 'Аналитика менеджеров';

    protected static ?string $title = 'Аналитика по менеджерам';

    protected static ?string $navigationGroup = 'Управление';

    protected static ?int $navigationSort = 6;

    public function getStats(): array
    {
        return Cache::remember('page_chat_analytics', 300, function () {
            return $this->buildStats();
        });
    }

    protected function buildStats(): array
    {
        $managers = DutyManager::active()->ordered()->get();
        $managerIds = $managers->pluck('id');

        $chatCounts = ChatConversation::whereIn('duty_manager_id', $managerIds)
            ->select('duty_manager_id', 'status', DB::raw('COUNT(*) as cnt'))
            ->groupBy('duty_manager_id', 'status')
            ->get()
            ->groupBy('duty_manager_id');

        $uniqueClients = ChatConversation::whereIn('duty_manager_id', $managerIds)
            ->where(function ($query) {
                $query->whereNotNull('visitor_name')
                      ->where('visitor_name', '!=', 'Гость')
                      ->orWhereNotNull('visitor_phone');
            })
            ->select('duty_manager_id', DB::raw('COUNT(DISTINCT COALESCE(visitor_phone, visitor_name)) as cnt'))
            ->groupBy('duty_manager_id')
            ->pluck('cnt', 'duty_manager_id');

        $messageCounts = ChatMessage::whereIn('manager_id', $managerIds)
            ->where('sender_type', 'manager')
            ->select('manager_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('manager_id')
            ->pluck('cnt', 'manager_id');

        $stats = [];

        foreach ($managers as $manager) {
            $grouped = $chatCounts->get($manager->id, collect());
            $totalChats = $grouped->sum('cnt');
            $activeChats = $grouped->where('status', 'active')->sum('cnt');
            $waitingChats = $grouped->where('status', 'waiting')->sum('cnt');
            $closedChats = $grouped->where('status', 'closed')->sum('cnt');

            $stats[] = [
                'manager' => $manager,
                'total_chats' => $totalChats,
                'active_chats' => $activeChats,
                'waiting_chats' => $waitingChats,
                'closed_chats' => $closedChats,
                'unique_clients' => $uniqueClients->get($manager->id, 0),
                'manager_messages' => $messageCounts->get($manager->id, 0),
                'avg_response_time' => null,
            ];
        }

        return $stats;
    }
}
