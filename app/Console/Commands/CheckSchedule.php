<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schedule;

class CheckSchedule extends Command
{
    protected $signature = 'schedule:check';
    protected $description = 'Показать точное время следующего запуска задач';

    public function handle()
    {
        $this->info('📅 Точное время запуска задач:');
        $this->line('');
        
        $events = Schedule::events();
        $now = now();
        
        if (empty($events)) {
            $this->warn('Нет запланированных задач');
            return Command::SUCCESS;
        }
        
        foreach ($events as $event) {
            $description = $event->description ?: 'N/A';
            $nextRun = $event->nextRunDate();
            $timeUntil = $now->diffForHumans($nextRun, true);
            $timeUntilMinutes = $now->diffInMinutes($nextRun);
            $expression = $event->expression;
            
            $this->line("📌 " . $this->getCommandName($event->command));
            $this->line("   Описание: {$description}");
            $this->line("   ⏰ Следующий запуск: {$nextRun->format('d.m.Y H:i:s')}");
            $this->line("   ⏳ Через: {$timeUntil} ({$timeUntilMinutes} мин.)");
            $this->line("   📋 Cron: {$expression}");
            $this->line('');
        }
        
        $this->line("Текущее время: " . $now->format('d.m.Y H:i:s'));
        
        return Command::SUCCESS;
    }
    
    private function getCommandName($command)
    {
        if (preg_match('/artisan\s+(\S+)/', $command, $matches)) {
            return $matches[1];
        }
        return $command;
    }
}

