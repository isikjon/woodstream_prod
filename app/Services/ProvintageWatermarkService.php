<?php

namespace App\Services;

/**
 * Сервис наложения ватермарки Провинтажа.
 * Использует ту же логику что WatermarkService, но с отдельным файлом ватермарки.
 */
class ProvintageWatermarkService extends WatermarkService
{
    public function __construct(
        string $watermarkPath,
        float $scale = 0.7,
        int $opacity = 50
    ) {
        // Обходим родительский конструктор — настраиваем вручную
        $this->watermarkPath = $this->ensurePng($watermarkPath);
        $this->watermarkOpacity = max(0, min(100, $opacity));
        $this->watermarkPosition = 'center';
        $this->watermarkScale = max(0.1, min(1.0, $scale));
    }
}
