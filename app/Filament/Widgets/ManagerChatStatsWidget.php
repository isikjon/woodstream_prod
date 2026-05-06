<?php

namespace App\Filament\Widgets;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\DutyManager;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class ManagerChatStatsWidget extends BaseWidget
{
    protected ?string $heading = 'Статистика по менеджерам';

    protected static ?int $sort = 1;

    protected static bool $isLazy = true;

    protected function getStats(): array
    {
        return Cache::remember('widget_chat_stats', 300, function () {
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
            $managerMessages = $messageCounts->get($manager->id, 0);

            $stats[] = Stat::make($manager->name, $totalChats . ' чатов')
                ->description(
                    "💬 {$managerMessages} сообщений • " .
                    "🟢 {$activeChats} актив. • ⏳ {$waitingChats} ожид."
                )
                ->descriptionIcon('heroicon-m-user-group')
                ->color($totalChats > 0 ? 'success' : 'gray')
                ->chart([$activeChats, $waitingChats, $closedChats]);
        }

        $unassignedChats = ChatConversation::whereNull('duty_manager_id')
            ->whereIn('status', ['active', 'waiting'])
            ->count();

        if ($unassignedChats > 0) {
            $stats[] = Stat::make('Неназначенные', $unassignedChats . ' чатов')
                ->description('Требуют назначения менеджера')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('warning');
        }

        return $stats;
    }
}
