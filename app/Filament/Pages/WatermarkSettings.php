<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Http\Request;

class WatermarkSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-photo';
    protected static ?string $navigationLabel = 'Водяной знак';
    protected static ?string $title = 'Настройки водяного знака';
    protected static ?string $slug = 'watermark-settings';
    protected static ?int $navigationSort = 101;
    protected static ?string $navigationGroup = 'Настройки';
    protected static string $view = 'filament.pages.watermark-settings';

    public static function getSettingsPath(): string
    {
        return storage_path('app/watermark_settings.json');
    }

    public static function getSettings(): array
    {
        $path = self::getSettingsPath();
        $defaults = [
            'scale' => (float) config('watermark.scale', 1.0),
            'opacity' => (int) config('watermark.opacity', 100),
            'enabled' => (bool) config('watermark.enabled', true),
        ];

        if (file_exists($path)) {
            $json = json_decode(file_get_contents($path), true);
            if (is_array($json)) {
                return array_merge($defaults, $json);
            }
        }

        return $defaults;
    }

    public static function saveSettings(array $data): void
    {
        $path = self::getSettingsPath();
        $dir = dirname($path);
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT));
    }
}
