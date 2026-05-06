<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class CleanupStorage extends Command
{
    protected $signature = 'storage:cleanup {--days=14 : Keep logs for this many days}';
    protected $description = 'Clean up old logs, cache, and temporary files to free disk space';

    public function handle()
    {
        $days = (int) $this->option('days');
        $this->info("🧹 Очистка storage (сохраняем файлы за последние {$days} дней)...");
        $this->newLine();

        $storagePath = storage_path();
        $totalFreed = 0;

        // 1. Очистка старых логов
        $this->info('1. Очистка старых логов...');
        $logsPath = storage_path('logs');
        if (File::exists($logsPath)) {
            $beforeSize = $this->getDirectorySize($logsPath);
            $this->cleanOldFiles($logsPath, $days, ['*.log', '*.log.*']);
            $afterSize = $this->getDirectorySize($logsPath);
            $freed = $beforeSize - $afterSize;
            $totalFreed += $freed;
            $this->info("   ✅ Освобождено: " . $this->formatBytes($freed));
        }
        $this->newLine();

        // 2. Обрезка больших логов (>100MB)
        $this->info('2. Проверка больших логов...');
        $this->trimLargeLogs($logsPath);
        $this->newLine();

        // 3. Очистка кэша
        $this->info('3. Очистка кэша...');
        try {
            Artisan::call('cache:clear');
            $this->info('   ✅ Кэш приложения очищен');
        } catch (\Exception $e) {
            $this->warn('   ⚠️  Не удалось очистить кэш: ' . $e->getMessage());
        }

        try {
            Artisan::call('view:clear');
            $this->info('   ✅ Кэш views очищен');
        } catch (\Exception $e) {
            $this->warn('   ⚠️  Не удалось очистить кэш views');
        }
        $this->newLine();

        // 4. Очистка старых скомпилированных views (старше 7 дней)
        $this->info('4. Очистка старых скомпилированных views...');
        $viewsPath = storage_path('framework/views');
        if (File::exists($viewsPath)) {
            $beforeSize = $this->getDirectorySize($viewsPath);
            $this->cleanOldFiles($viewsPath, 7);
            $afterSize = $this->getDirectorySize($viewsPath);
            $freed = $beforeSize - $afterSize;
            $totalFreed += $freed;
            $this->info("   ✅ Освобождено: " . $this->formatBytes($freed));
        }
        $this->newLine();

        // 5. Очистка старых сессий (если используется file driver, старше 30 дней)
        $this->info('5. Очистка старых сессий...');
        $sessionsPath = storage_path('framework/sessions');
        if (File::exists($sessionsPath)) {
            $beforeSize = $this->getDirectorySize($sessionsPath);
            $this->cleanOldFiles($sessionsPath, 30);
            $afterSize = $this->getDirectorySize($sessionsPath);
            $freed = $beforeSize - $afterSize;
            $totalFreed += $freed;
            $this->info("   ✅ Освобождено: " . $this->formatBytes($freed));
        }
        $this->newLine();

        // 6. Очистка временных файлов
        $this->info('6. Очистка временных файлов...');
        $tempFiles = File::glob($storagePath . '/**/*.tmp');
        $tempFiles = array_merge($tempFiles, File::glob($storagePath . '/**/*.temp'));
        $tempFiles = array_merge($tempFiles, File::glob($storagePath . '/**/*.backup'));
        
        $tempFreed = 0;
        foreach ($tempFiles as $file) {
            if (File::exists($file)) {
                $tempFreed += File::size($file);
                File::delete($file);
            }
        }
        $totalFreed += $tempFreed;
        $this->info("   ✅ Удалено файлов: " . count($tempFiles) . " (" . $this->formatBytes($tempFreed) . ")");
        $this->newLine();

        // Результат
        $this->info('=== ГОТОВО! ===');
        $this->info("💾 Всего освобождено места: " . $this->formatBytes($totalFreed));
        
        // Показываем использование storage
        $storageSize = $this->getDirectorySize($storagePath);
        $this->newLine();
        $this->info("📊 Текущий размер storage: " . $this->formatBytes($storageSize));
        
        return Command::SUCCESS;
    }

    private function cleanOldFiles(string $path, int $days, array $patterns = ['*']): int
    {
        $count = 0;
        $cutoffTime = now()->subDays($days)->getTimestamp();

        foreach ($patterns as $pattern) {
            $files = File::glob($path . '/' . $pattern);
            foreach ($files as $file) {
                if (File::isFile($file) && File::lastModified($file) < $cutoffTime) {
                    File::delete($file);
                    $count++;
                }
            }
        }

        return $count;
    }

    private function trimLargeLogs(string $logsPath): void
    {
        if (!File::exists($logsPath)) {
            return;
        }

        $files = File::glob($logsPath . '/*.log');
        $maxSize = 100 * 1024 * 1024; // 100MB

        foreach ($files as $file) {
            if (File::exists($file) && File::size($file) > $maxSize) {
                $size = File::size($file);
                $this->warn("   ⚠️  Большой файл: " . basename($file) . " (" . $this->formatBytes($size) . ")");
                
                try {
                    $lines = file($file);
                    if (count($lines) > 1000) {
                        $lastLines = array_slice($lines, -1000);
                        File::put($file, implode('', $lastLines));
                        $this->info("   ✅ Файл обрезан до последних 1000 строк");
                    }
                } catch (\Exception $e) {
                    $this->error("   ❌ Ошибка при обрезке файла: " . $e->getMessage());
                }
            }
        }
    }

    private function getDirectorySize(string $path): int
    {
        if (!File::exists($path)) {
            return 0;
        }

        $size = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }

        return $size;
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}

