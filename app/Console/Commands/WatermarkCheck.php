<?php

namespace App\Console\Commands;

use App\Services\WatermarkService;
use Illuminate\Console\Command;

class WatermarkCheck extends Command
{
    protected $signature = 'watermark:check';
    protected $description = 'Verify watermark configuration';

    public function handle(WatermarkService $service): int
    {
        $this->info('=== Watermark Diagnostics ===');
        $this->newLine();

        // 1. Конфигурация
        $enabled = config('watermark.enabled', true);
        $customPath = config('watermark.path');
        $this->info('Enabled: ' . ($enabled ? 'YES' : 'NO'));
        $this->info('Custom path (env): ' . ($customPath ?: '(not set)'));
        $this->newLine();

        // 2. Поиск файлов
        $this->info('--- File search ---');
        $candidates = [
            'PNG' => public_path('images/watermark.png'),
            'SVG' => public_path('images/watermark.svg'),
            'Cached PNG' => storage_path('app/watermark_cache/watermark.png'),
        ];

        foreach ($candidates as $label => $path) {
            $exists = file_exists($path);
            $status = $exists ? '<fg=green>FOUND</>' : '<fg=red>NOT FOUND</>';
            $this->line("  {$label}: {$status}");
            $this->line("    Path: {$path}");
            if ($exists) {
                $this->line("    Size: " . number_format(filesize($path)) . " bytes");
                $this->line("    Modified: " . date('Y-m-d H:i:s', filemtime($path)));
            }
        }
        $this->newLine();

        // 3. Imagick
        $this->info('--- Imagick ---');
        $imagickLoaded = extension_loaded('imagick');
        $this->line('  Extension: ' . ($imagickLoaded ? '<fg=green>LOADED</>' : '<fg=red>NOT LOADED</>'));
        if ($imagickLoaded) {
            $this->line('  Version: ' . \Imagick::getVersion()['versionString']);
            $formats = \Imagick::queryFormats('SVG');
            $this->line('  SVG support: ' . (!empty($formats) ? '<fg=green>YES</>' : '<fg=red>NO</>'));
        }
        $this->newLine();

        // 4. GD
        $this->info('--- GD ---');
        $gdInfo = function_exists('gd_info') ? gd_info() : null;
        $this->line('  Extension: ' . ($gdInfo ? '<fg=green>LOADED</>' : '<fg=red>NOT LOADED</>'));
        if ($gdInfo) {
            $this->line('  PNG support: ' . (!empty($gdInfo['PNG Support']) ? '<fg=green>YES</>' : '<fg=red>NO</>'));
        }
        $this->newLine();

        // 5. Итоговый результат
        $this->info('--- Result ---');
        $resolvedPath = $service->getWatermarkPath();
        $this->line('  Resolved path: ' . $resolvedPath);

        if ($service->isConfigured()) {
            $this->info('  Status: <fg=green>OK</> — watermark ready');
            return Command::SUCCESS;
        }

        $this->error('  Status: FAIL — watermark file not usable');
        $this->newLine();
        $this->warn('Solutions (pick one):');
        $this->line('  1. Put a PNG file at: public/images/watermark.png');
        $this->line('  2. Install Imagick (pecl install imagick) to auto-convert SVG → PNG');
        $this->line('  3. Set WATERMARK_PATH=/full/path/to/watermark.png in .env');

        return Command::FAILURE;
    }
}
