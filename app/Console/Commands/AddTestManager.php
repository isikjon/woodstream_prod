<?php

namespace App\Console\Commands;

use App\Models\DutyManager;
use Illuminate\Console\Command;

class AddTestManager extends Command
{
    protected $signature = 'manager:add-test {username} {name?}';
    protected $description = 'Добавить тестового менеджера для Telegram';

    public function handle()
    {
        $username = $this->argument('username');
        $name = $this->argument('name') ?: 'Тестовый менеджер';
        
        $username = ltrim($username, '@');
        
        $existing = DutyManager::where('telegram', '@' . $username)
            ->orWhere('telegram', $username)
            ->first();
            
        if ($existing) {
            $this->info("Менеджер с username @{$username} уже существует:");
            $this->line("ID: {$existing->id}");
            $this->line("Имя: {$existing->name}");
            $this->line("Telegram: {$existing->telegram}");
            $this->line("Chat ID: " . ($existing->telegram_chat_id ?: 'не подключен'));
            return;
        }
        
        $maxOrder = DutyManager::max('order') ?? 0;
        
        $manager = DutyManager::create([
            'name' => $name,
            'phone' => '+7 (999) 999-99-99',
            'telegram' => '@' . $username,
            'is_active' => true,
            'order' => $maxOrder + 1,
        ]);
        
        $this->info("✅ Менеджер добавлен:");
        $this->line("ID: {$manager->id}");
        $this->line("Имя: {$manager->name}");
        $this->line("Telegram: {$manager->telegram}");
        $this->line("");
        $this->line("📝 Инструкция:");
        $this->line("1. Менеджер должен написать боту команду /connect");
        $this->line("2. После этого telegram_chat_id заполнится автоматически");
        $this->line("3. Уведомления о новых чатах будут приходить в Telegram");
    }
}
