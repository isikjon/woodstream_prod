<?php

namespace App\Filament\Resources\ChatConversationResource\Widgets;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ChatStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $today = now()->toDateString();
        $weekAgo = now()->subWeek()->toDateString();

        $todayCount = ChatConversation::whereDate('created_at', $today)->count();
        $weekCount = ChatConversation::whereDate('created_at', '>=', $weekAgo)->count();
        $activeCount = ChatConversation::where('status', 'active')->count();
        $unreadCount = ChatConversation::where('unread_count', '>', 0)->count();
        
        $avgResponseTime = $this->calculateAverageResponseTime();

        return [
            Stat::make('Чатов сегодня', $todayCount)
                ->description('Новых обращений')
                ->descriptionIcon('heroicon-m-chat-bubble-left-right')
                ->color('primary'),
            Stat::make('За неделю', $weekCount)
                ->description('Всего обращений')
                ->descriptionIcon('heroicon-m-calendar')
                ->color('gray'),
            Stat::make('Активных', $activeCount)
                ->description('Открытых чатов')
                ->descriptionIcon('heroicon-m-signal')
                ->color('success'),
            Stat::make('Непрочитанных', $unreadCount)
                ->description('Ожидают ответа')
                ->descriptionIcon('heroicon-m-bell-alert')
                ->color($unreadCount > 0 ? 'danger' : 'gray'),
            Stat::make('Ср. время ответа', $avgResponseTime)
                ->description('Первый ответ')
                ->descriptionIcon('heroicon-m-clock')
                ->color('info'),
        ];
    }

    protected function calculateAverageResponseTime(): string
    {
        $conversations = ChatConversation::with(['messages' => function ($q) {
            $q->orderBy('created_at', 'asc');
        }])
        ->whereHas('messages', function ($q) {
            $q->where('sender_type', 'manager');
        })
        ->whereDate('created_at', '>=', now()->subWeek())
        ->get();

        $responseTimes = [];

        foreach ($conversations as $conversation) {
            $firstVisitor = $conversation->messages->where('sender_type', 'visitor')->first();
            $firstManager = $conversation->messages->where('sender_type', 'manager')->first();

            if ($firstVisitor && $firstManager && $firstManager->created_at > $firstVisitor->created_at) {
                $responseTimes[] = $firstVisitor->created_at->diffInSeconds($firstManager->created_at);
            }
        }

        if (empty($responseTimes)) {
            return '—';
        }

        $avgSeconds = array_sum($responseTimes) / count($responseTimes);

        if ($avgSeconds < 60) {
            return round($avgSeconds) . ' сек';
        } elseif ($avgSeconds < 3600) {
            return round($avgSeconds / 60) . ' мин';
        } else {
            return round($avgSeconds / 3600, 1) . ' ч';
        }
    }
}
