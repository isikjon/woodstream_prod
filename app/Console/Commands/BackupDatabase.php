<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database';
    protected $description = 'Создать полный бэкап базы данных';

    public function handle()
    {
        $this->info('🔄 Запуск бэкапа базы данных...');
        
        $scriptPath = base_path('backup_db_full.sh');
        
        if (!File::exists($scriptPath)) {
            $this->error("✗ Скрипт бэкапа не найден: $scriptPath");
            return Command::FAILURE;
        }
        
        if (!is_executable($scriptPath)) {
            $this->warn("⚠ Скрипт не имеет прав на выполнение");
            $this->warn("   Установите права: sudo chmod +x $scriptPath");
            $this->warn("   Продолжаем попытку запуска...");
        }
        
        $this->info("📝 Запуск скрипта: $scriptPath");
        
        $output = [];
        $returnCode = 0;
        exec("bash $scriptPath 2>&1", $output, $returnCode);
        
        $backupSuccess = false;
        $backupFile = null;
        
        foreach ($output as $line) {
            if (str_contains($line, 'Backup file:') || str_contains($line, 'backup_full_')) {
                preg_match('/backup_full_[^\s]+\.sql/', $line, $matches);
                if (!empty($matches[0])) {
                    $backupFile = base_path('storage/backups/' . $matches[0]);
                }
            }
            if (str_contains($line, 'FULL BACKUP COMPLETED SUCCESSFULLY')) {
                $backupSuccess = true;
            }
        }
        
        if ($backupSuccess || ($backupFile && File::exists($backupFile) && File::size($backupFile) > 0)) {
            $this->info('✓ Бэкап успешно создан');
            if ($backupFile) {
                $size = File::size($backupFile);
                $this->info("  Файл: $backupFile");
                $this->info("  Размер: " . $this->formatBytes($size));
            }
            if (!empty($output)) {
                $this->line('');
                $printSummary = false;

                foreach ($output as $line) {
                    if (str_contains($line, 'Summary:')) {
                        $printSummary = true;
                        $this->line($line);
                        continue;
                    }

                    if ($printSummary) {
                        $trimmed = trim($line);
                        if ($trimmed === '' || str_starts_with($trimmed, '=')) {
                            $printSummary = false;
                        } else {
                            $this->line($line);
                            continue;
                        }
                    }

                    if (str_contains($line, '✓') || str_contains($line, '✗') || str_contains($line, '⚠')) {
                        $this->line($line);
                    }
                }
            }
            return Command::SUCCESS;
        } else {
            $this->error('✗ Ошибка при создании бэкапа');
            if (!empty($output)) {
                $this->error(implode("\n", array_slice($output, -20)));
            }
            return Command::FAILURE;
        }
    }
    
    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}

