<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ProvintageWatermarkService;

class ApplyProvintageWatermark extends Command
{
    protected $signature = 'watermark:provintage
                            {--check : Только подсчёт файлов, без обработки}
                            {--force : Перезаписать уже существующие файлы в watermarks_pro}
                            {--existing-only : Обработать только файлы, которые уже есть в watermarks_pro (заменить вудстрим-ватермарк на провинтаж)}
                            {--limit=0 : Обработать только N файлов (0 = все)}';

    protected $description = 'Наложить ватермарк Провинтажа на все оригиналы и сохранить в img/watermarks_pro/';

    public function handle(): int
    {
        $watermarkPath = config('provintage.watermark_path');
        $scale         = (float) config('provintage.watermark_scale', 0.55);
        $opacity       = (int)   config('provintage.watermark_opacity', 75);

        if (!file_exists($watermarkPath)) {
            $this->error("Ватермарк не найден: {$watermarkPath}");
            $this->error('Положите файл watermark_provintage.png в public/images/ или задайте PROVINTAGE_WATERMARK_PATH в .env');
            return Command::FAILURE;
        }

        $originalsDir  = public_path('images/uploads/originals');
        $outputDir     = public_path('img/watermarks_pro');

        if (!is_dir($originalsDir)) {
            $this->error("Папка оригиналов не найдена: {$originalsDir}");
            return Command::FAILURE;
        }

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
            $this->info("Создана папка: {$outputDir}");
        }

        $existingOnly = $this->option('existing-only');

        if ($existingOnly) {
            // Только файлы, которые уже есть в watermarks_pro
            $files = array_values(array_filter(
                scandir($outputDir),
                fn($f) => preg_match('/\.(jpe?g|png|webp)$/i', $f)
            ));
        } else {
            $files = array_values(array_filter(
                scandir($originalsDir),
                fn($f) => preg_match('/\.(jpe?g|png|webp)$/i', $f)
            ));
        }

        $total = count($files);
        $limit = (int) $this->option('limit');
        $force = $this->option('force');
        $check = $this->option('check');

        if ($limit > 0) {
            $files = array_slice($files, 0, $limit);
        }

        $this->info("=== НАЛОЖЕНИЕ ВАТЕРМАРКА ПРОВИНТАЖА ===");
        $this->info("Ватермарк: {$watermarkPath}");
        $this->info("Scale: {$scale}, Opacity: {$opacity}%");
        $this->info("Оригиналы: {$originalsDir}");
        $this->info("Сохранение: {$outputDir}");
        if ($existingOnly) {
            $this->info("Режим: только существующие в watermarks_pro ({$total} файлов)");
        } else {
            $this->info("Файлов найдено: {$total}" . ($limit > 0 ? " (обрабатываем: {$limit})" : ''));
        }
        $this->newLine();

        if ($check) {
            $this->warn('Режим проверки — изменений не будет');
            return Command::SUCCESS;
        }

        $service = new ProvintageWatermarkService($watermarkPath, $scale, $opacity);

        $processed = 0;
        $skipped   = 0;
        $failed    = 0;

        $bar = $this->output->createProgressBar(count($files));
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% | %message%');
        $bar->setMessage('Начинаем...');
        $bar->start();

        foreach ($files as $filename) {
            $srcPath = $originalsDir . '/' . $filename;
            $dstPath = $outputDir . '/' . $filename;

            $bar->setMessage($filename);

            // В режиме --existing-only файл уже есть в watermarks_pro, но оригинал может не существовать
            if ($existingOnly && !file_exists($srcPath)) {
                $skipped++;
                $bar->advance();
                continue;
            }

            if (!$existingOnly && !$force && file_exists($dstPath)) {
                $skipped++;
                $bar->advance();
                continue;
            }

            // Копируем чистый оригинал поверх текущего (затираем старый ватермарк)
            if (!copy($srcPath, $dstPath)) {
                $failed++;
                $bar->advance();
                continue;
            }

            if ($service->applyWatermark($dstPath)) {
                $processed++;
            } else {
                $failed++;
                @unlink($dstPath);
            }

            $bar->advance();
        }

        $bar->setMessage('Готово!');
        $bar->finish();
        $this->newLine(2);

        $this->info('=== ИТОГО ===');
        $this->info("Обработано: {$processed}");
        if ($skipped > 0) {
            $this->info("Пропущено (уже есть): {$skipped} (используйте --force для перезаписи)");
        }
        if ($failed > 0) {
            $this->warn("Ошибки: {$failed}");
        }
        $this->info('✅ Готово! Файлы в: ' . $outputDir);

        return Command::SUCCESS;
    }
}
