<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class WatermarkService
{
    protected $watermarkPath;
    protected $watermarkOpacity;
    protected $watermarkPosition;
    protected $watermarkScale;

    /** @var bool Массовый режим — отключает логирование для скорости */
    protected bool $massMode = false;

    /** @var array Кэш водяных знаков по размеру ["{w}x{h}" => GdImage] */
    protected array $watermarkCache = [];

    /** @var int Макс. количество размеров в кэше */
    protected int $cacheLimit = 20;

    public function __construct()
    {
        $customPath = config('watermark.path');
        if ($customPath && file_exists($customPath)) {
            $this->watermarkPath = $this->ensurePng($customPath);
        } else {
            $this->watermarkPath = $this->resolveWatermarkPath();
        }
        // Загружаем настройки: JSON файл > config > defaults
        $settings = $this->loadSettings();
        $this->watermarkOpacity = (int) ($settings['opacity'] ?? config('watermark.opacity', 100));
        $this->watermarkPosition = 'center';
        $this->watermarkScale = (float) ($settings['scale'] ?? config('watermark.scale', 1.0));
    }

    /**
     * Массовый режим — отключает логирование для скорости.
     */
    public function setMassMode(bool $mode): self
    {
        $this->massMode = $mode;
        return $this;
    }

    /**
     * Очистка кэша водяных знаков (для освобождения памяти).
     */
    public function clearCache(): void
    {
        foreach ($this->watermarkCache as $cached) {
            if (is_resource($cached) || $cached instanceof \GdImage) {
                @imagedestroy($cached);
            }
        }
        $this->watermarkCache = [];
    }

    /**
     * Ищем файл ватермарки: сначала PNG, затем SVG (с конвертацией в PNG).
     */
    protected function resolveWatermarkPath(): string
    {
        // 1. Сначала ищем готовый PNG
        $pngCandidates = [
            public_path('images/watermark.png'),
            base_path('public/images/watermark.png'),
        ];

        foreach ($pngCandidates as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        // 2. Ищем SVG и конвертируем в PNG
        $svgCandidates = [
            public_path('images/watermark.svg'),
            base_path('public/images/watermark.svg'),
        ];

        foreach ($svgCandidates as $svgPath) {
            if (file_exists($svgPath)) {
                $converted = $this->convertSvgToPng($svgPath);
                if ($converted) {
                    return $converted;
                }
            }
        }

        // 3. Fallback — путь по умолчанию (будет отловлен в applyWatermark)
        return public_path('images/watermark.png');
    }

    /**
     * Если путь указывает на SVG — конвертируем в PNG.
     */
    protected function ensurePng(string $path): string
    {
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg') {
            $converted = $this->convertSvgToPng($path);
            return $converted ?: $path;
        }
        return $path;
    }

    /**
     * Конвертирует SVG в PNG через Imagick или CLI convert. Результат кэшируется.
     */
    protected function convertSvgToPng(string $svgPath): ?string
    {
        $cacheDir = storage_path('app/watermark_cache');
        $svgBasename = pathinfo($svgPath, PATHINFO_FILENAME);
        $cachedPng = $cacheDir . '/' . $svgBasename . '.png';

        if (file_exists($cachedPng) && filemtime($cachedPng) >= filemtime($svgPath)) {
            return $cachedPng;
        }

        if (!file_exists($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }

        $svgContent = file_get_contents($svgPath);

        $width = 1648;
        $height = 405;

        if (preg_match('/viewBox="([^"]+)"/', $svgContent, $matches)) {
            $vb = explode(' ', trim($matches[1]));
            if (count($vb) === 4) {
                $vbWidth = (float) $vb[2];
                $vbHeight = (float) $vb[3];
                $width = (int) ($vbWidth * 2);
                $height = (int) ($vbHeight * 2);
            }
        }

        // 1) Imagick PHP extension
        if (extension_loaded('imagick')) {
            try {
                $imagick = new \Imagick();
                $imagick->setBackgroundColor(new \ImagickPixel('transparent'));
                $imagick->setResolution(300, 300);
                $imagick->readImageBlob($svgContent);
                $imagick->setImageFormat('png32');
                $imagick->resizeImage($width, $height, \Imagick::FILTER_LANCZOS, 1);
                $imagick->writeImage($cachedPng);
                $imagick->destroy();

                \Log::info('[WATERMARK] SVG → PNG через Imagick: ' . $cachedPng . " ({$width}x{$height})");
                return $cachedPng;
            } catch (\Exception $e) {
                \Log::warning('[WATERMARK] Imagick не смог: ' . $e->getMessage() . ' — пробуем CLI');
            }
        }

        // 2) rsvg-convert (лучшее качество для SVG)
        $rsvg = trim(shell_exec('which rsvg-convert 2>/dev/null') ?? '');
        if ($rsvg) {
            $cmd = sprintf(
                '%s -w %d -h %d -f png -o %s %s 2>&1',
                escapeshellarg($rsvg), $width, $height,
                escapeshellarg($cachedPng), escapeshellarg($svgPath)
            );
            exec($cmd, $output, $code);
            if ($code === 0 && file_exists($cachedPng) && filesize($cachedPng) > 100) {
                \Log::info("[WATERMARK] SVG → PNG через rsvg-convert: {$cachedPng} ({$width}x{$height})");
                return $cachedPng;
            }
            \Log::warning('[WATERMARK] rsvg-convert fail: ' . implode("\n", $output));
        }

        // 3) CLI convert (ImageMagick)
        $convert = trim(shell_exec('which convert 2>/dev/null') ?? '');
        if ($convert) {
            $cmd = sprintf(
                '%s -background none -density 300 -resize %dx%d %s %s 2>&1',
                escapeshellarg($convert), $width, $height,
                escapeshellarg($svgPath), escapeshellarg($cachedPng)
            );
            exec($cmd, $output, $code);
            if ($code === 0 && file_exists($cachedPng) && filesize($cachedPng) > 100) {
                \Log::info("[WATERMARK] SVG → PNG через CLI convert: {$cachedPng} ({$width}x{$height})");
                return $cachedPng;
            }
            \Log::warning('[WATERMARK] CLI convert fail: ' . implode("\n", $output));
        }

        // 4) Inkscape fallback
        $inkscape = trim(shell_exec('which inkscape 2>/dev/null') ?? '');
        if ($inkscape) {
            $cmd = sprintf(
                '%s --export-type=png --export-filename=%s -w %d -h %d %s 2>&1',
                escapeshellarg($inkscape), escapeshellarg($cachedPng),
                $width, $height, escapeshellarg($svgPath)
            );
            exec($cmd, $output, $code);
            if ($code === 0 && file_exists($cachedPng) && filesize($cachedPng) > 100) {
                \Log::info("[WATERMARK] SVG → PNG через Inkscape: {$cachedPng} ({$width}x{$height})");
                return $cachedPng;
            }
        }

        \Log::error('[WATERMARK] Не удалось сконвертировать SVG в PNG. '
            . 'Нужен один из: PHP Imagick, rsvg-convert, ImageMagick convert, Inkscape. '
            . 'SVG: ' . $svgPath);
        return null;
    }

    public function applyWatermark(string $imagePath): bool
    {
        // Проверяем enabled из JSON настроек или из конфига
        $settings = $this->loadSettings();
        $enabled = $settings['enabled'] ?? config('watermark.enabled', true);
        if (!$enabled) {
            return true;
        }
        try {
            if (!$this->massMode) {
                \Log::info('[WATERMARK] ===== START =====');
                \Log::info('[WATERMARK] Image path: ' . $imagePath);
            }

            if (!file_exists($imagePath)) {
                if (!$this->massMode) {
                    \Log::error('[WATERMARK] ❌ Image file not found: ' . $imagePath);
                }
                return false;
            }

            if (!file_exists($this->watermarkPath)) {
                \Log::error('[WATERMARK] ❌ Watermark file not found: ' . $this->watermarkPath);
                return false;
            }

            $imageInfo = @getimagesize($imagePath);
            if (!$imageInfo) {
                if (!$this->massMode) {
                    \Log::error('[WATERMARK] ❌ Unable to get image info: ' . $imagePath);
                }
                return false;
            }

            $imageWidth = $imageInfo[0];
            $imageHeight = $imageInfo[1];
            $imageType = $imageInfo[2];

            $image = $this->loadImage($imagePath, $imageType);
            if (!$image) {
                if (!$this->massMode) {
                    \Log::error('[WATERMARK] ❌ Failed to load image');
                }
                return false;
            }

            $watermarkWidth = (int)($imageWidth * $this->watermarkScale);
            // Сохраняем реальные пропорции файла ватермарка
            $wmInfo = @getimagesize($this->watermarkPath);
            if ($wmInfo && $wmInfo[0] > 0) {
                $watermarkHeight = (int)($watermarkWidth * $wmInfo[1] / $wmInfo[0]);
            } else {
                $watermarkHeight = (int)($watermarkWidth * 0.25);
            }

            if ($watermarkWidth < 1 || $watermarkHeight < 1) {
                imagedestroy($image);
                return false;
            }

            // Используем кэшированный водяной знак если есть
            $watermark = $this->getCachedWatermark($watermarkWidth, $watermarkHeight);
            if (!$watermark) {
                if (!$this->massMode) {
                    \Log::error('[WATERMARK] ❌ Failed to create watermark');
                }
                imagedestroy($image);
                return false;
            }

            $position = $this->calculatePosition($imageWidth, $imageHeight, $watermarkWidth, $watermarkHeight);

            // Включаем альфа-блендинг на целевом изображении
            imagealphablending($image, true);

            if ($this->watermarkOpacity >= 100) {
                // При 100% непрозрачности — используем быструю встроенную функцию
                imagecopy(
                    $image,
                    $watermark,
                    $position['x'],
                    $position['y'],
                    0,
                    0,
                    $watermarkWidth,
                    $watermarkHeight
                );
            } else {
                // При частичной непрозрачности — используем попиксельный метод
                $this->imageCopyMergeAlpha(
                    $image,
                    $watermark,
                    $position['x'],
                    $position['y'],
                    0,
                    0,
                    $watermarkWidth,
                    $watermarkHeight,
                    $this->watermarkOpacity
                );
            }

            $this->saveImage($image, $imagePath, $imageType);
            imagedestroy($image);
            // НЕ уничтожаем $watermark — он в кэше

            if (!$this->massMode) {
                \Log::info('[WATERMARK] ===== SUCCESS =====');
            }
            return true;
        } catch (\Exception $e) {
            if (!$this->massMode) {
                \Log::error('[WATERMARK] ❌ Exception: ' . $e->getMessage());
                \Log::error('[WATERMARK] Stack trace: ' . $e->getTraceAsString());
            }
            return false;
        }
    }

    protected function loadImage($path, $type)
    {
        switch ($type) {
            case IMAGETYPE_JPEG:
                return imagecreatefromjpeg($path);
            case IMAGETYPE_PNG:
                $image = imagecreatefrompng($path);
                imagealphablending($image, true);
                imagesavealpha($image, true);
                return $image;
            case IMAGETYPE_GIF:
                return imagecreatefromgif($path);
            case IMAGETYPE_WEBP:
                return imagecreatefromwebp($path);
            default:
                return false;
        }
    }

    protected function saveImage($image, $path, $type, $quality = 90)
    {
        switch ($type) {
            case IMAGETYPE_JPEG:
                imagejpeg($image, $path, $quality);
                break;
            case IMAGETYPE_PNG:
                imagepng($image, $path, (int)(9 - ($quality / 10)));
                break;
            case IMAGETYPE_GIF:
                imagegif($image, $path);
                break;
            case IMAGETYPE_WEBP:
                imagewebp($image, $path, $quality);
                break;
        }
    }

    /**
     * Получить водяной знак из кэша или создать новый.
     */
    protected function getCachedWatermark(int $width, int $height)
    {
        $key = "{$width}x{$height}";

        if (isset($this->watermarkCache[$key])) {
            return $this->watermarkCache[$key];
        }

        $watermark = $this->createWatermarkFromImage($width, $height);
        if (!$watermark) {
            return null;
        }

        // Ограничиваем кэш — удаляем самый старый
        if (count($this->watermarkCache) >= $this->cacheLimit) {
            $oldest = array_key_first($this->watermarkCache);
            if (is_resource($this->watermarkCache[$oldest]) || $this->watermarkCache[$oldest] instanceof \GdImage) {
                @imagedestroy($this->watermarkCache[$oldest]);
            }
            unset($this->watermarkCache[$oldest]);
        }

        $this->watermarkCache[$key] = $watermark;
        return $watermark;
    }

    protected function createWatermarkFromImage($width, $height)
    {
        // Определяем реальный формат файла (не по расширению!)
        $imageInfo = @getimagesize($this->watermarkPath);
        if (!$imageInfo) {
            \Log::error('[WATERMARK] Не удалось определить формат файла водяного знака: ' . $this->watermarkPath);
            return false;
        }

        $imageType = $imageInfo[2];
        if (!$this->massMode) {
            \Log::info('[WATERMARK] Формат файла водяного знака: ' . image_type_to_mime_type($imageType));
        }

        // Загружаем водяной знак в зависимости от формата
        $originalWatermark = match ($imageType) {
            IMAGETYPE_PNG => imagecreatefrompng($this->watermarkPath),
            IMAGETYPE_JPEG => imagecreatefromjpeg($this->watermarkPath),
            IMAGETYPE_GIF => imagecreatefromgif($this->watermarkPath),
            IMAGETYPE_WEBP => imagecreatefromwebp($this->watermarkPath),
            default => null,
        };

        if (!$originalWatermark) {
            \Log::error('[WATERMARK] Не удалось загрузить файл водяного знака: ' . $this->watermarkPath);
            return false;
        }

        // Сохраняем альфа-канал (для PNG)
        imagealphablending($originalWatermark, false);
        imagesavealpha($originalWatermark, true);

        $originalWidth = imagesx($originalWatermark);
        $originalHeight = imagesy($originalWatermark);

        // Если исходник НЕ PNG (JPEG и др.) — у него нет прозрачности.
        // Конвертируем тёмный/чёрный фон в прозрачный, оставляя светлые элементы (логотип).
        $needsBackgroundRemoval = ($imageType !== IMAGETYPE_PNG);

        if ($needsBackgroundRemoval) {
            if (!$this->massMode) {
                \Log::info('[WATERMARK] Файл не PNG — выполняем удаление тёмного фона');
            }
            $originalWatermark = $this->removeBlackBackground($originalWatermark, $originalWidth, $originalHeight);
        }

        // Создаем изображение нужного размера с прозрачным фоном
        $watermark = imagecreatetruecolor($width, $height);
        imagealphablending($watermark, false);
        imagesavealpha($watermark, true);

        $transparent = imagecolorallocatealpha($watermark, 0, 0, 0, 127);
        imagefill($watermark, 0, 0, $transparent);

        // Масштабируем водяной знак
        imagecopyresampled(
            $watermark,
            $originalWatermark,
            0, 0, 0, 0,
            $width, $height,
            $originalWidth, $originalHeight
        );

        imagedestroy($originalWatermark);
        imagesavealpha($watermark, true);

        return $watermark;
    }

    /**
     * Удаляет тёмный/чёрный фон с изображения, делая его прозрачным.
     * Светлые пиксели (логотип) остаются видимыми.
     */
    protected function removeBlackBackground($image, int $width, int $height)
    {
        $result = imagecreatetruecolor($width, $height);
        imagealphablending($result, false);
        imagesavealpha($result, true);

        // Порог яркости: пиксели темнее этого значения считаются фоном
        $brightnessThreshold = 80;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                // Яркость пикселя (0-255)
                $brightness = (int)(($r + $g + $b) / 3);

                if ($brightness <= $brightnessThreshold) {
                    // Тёмный пиксель → делаем полностью прозрачным
                    $color = imagecolorallocatealpha($result, 0, 0, 0, 127);
                } else {
                    // Светлый пиксель → оставляем белым, прозрачность пропорциональна яркости
                    // Чем ярче пиксель, тем он более непрозрачный
                    $alpha = (int)(127 - (($brightness - $brightnessThreshold) / (255 - $brightnessThreshold)) * 127);
                    $alpha = max(0, min(127, $alpha));
                    $color = imagecolorallocatealpha($result, $r, $g, $b, $alpha);
                }

                imagesetpixel($result, $x, $y, $color);
            }
        }

        imagedestroy($image);
        return $result;
    }

    protected function imageCopyMergeAlpha($dst_im, $src_im, $dst_x, $dst_y, $src_x, $src_y, $src_w, $src_h, $pct)
    {
        // Получаем ширину и высоту водяного знака
        $pct = $pct / 100;
        
        // Создаем временное изображение
        $cut = imagecreatetruecolor($src_w, $src_h);
        
        // Копируем часть целевого изображения, куда будет наложен водяной знак
        imagecopy($cut, $dst_im, 0, 0, $dst_x, $dst_y, $src_w, $src_h);
        
        // Накладываем водяной знак попиксельно с учетом альфа-канала
        for ($y = 0; $y < $src_h; $y++) {
            for ($x = 0; $x < $src_w; $x++) {
                // Получаем цвет пикселя водяного знака
                $rgb_src = imagecolorat($src_im, $src_x + $x, $src_y + $y);
                $src_alpha = ($rgb_src >> 24) & 0xFF;
                
                // Если пиксель полностью прозрачный, пропускаем его
                if ($src_alpha == 127) {
                    continue;
                }
                
                // Получаем цвет пикселя основного изображения
                $rgb_dst = imagecolorat($cut, $x, $y);
                
                // Извлекаем компоненты RGB
                $src_r = ($rgb_src >> 16) & 0xFF;
                $src_g = ($rgb_src >> 8) & 0xFF;
                $src_b = $rgb_src & 0xFF;
                
                $dst_r = ($rgb_dst >> 16) & 0xFF;
                $dst_g = ($rgb_dst >> 8) & 0xFF;
                $dst_b = $rgb_dst & 0xFF;
                
                // Вычисляем непрозрачность с учетом альфа-канала PNG
                $alpha = (1 - ($src_alpha / 127)) * $pct;
                
                // Смешиваем цвета
                $out_r = (int)(($src_r * $alpha) + ($dst_r * (1 - $alpha)));
                $out_g = (int)(($src_g * $alpha) + ($dst_g * (1 - $alpha)));
                $out_b = (int)(($src_b * $alpha) + ($dst_b * (1 - $alpha)));
                
                // Устанавливаем новый цвет пикселя
                $color = imagecolorallocate($cut, $out_r, $out_g, $out_b);
                imagesetpixel($cut, $x, $y, $color);
            }
        }
        
        // Копируем результат обратно на целевое изображение
        imagecopy($dst_im, $cut, $dst_x, $dst_y, 0, 0, $src_w, $src_h);
        
        // Освобождаем память
        imagedestroy($cut);
    }

    protected function calculatePosition($imageWidth, $imageHeight, $watermarkWidth, $watermarkHeight)
    {
        switch ($this->watermarkPosition) {
            case 'top-left':
                return ['x' => 10, 'y' => 10];
            case 'top-right':
                return ['x' => $imageWidth - $watermarkWidth - 10, 'y' => 10];
            case 'bottom-left':
                return ['x' => 10, 'y' => $imageHeight - $watermarkHeight - 10];
            case 'bottom-right':
                return ['x' => $imageWidth - $watermarkWidth - 10, 'y' => $imageHeight - $watermarkHeight - 10];
            case 'center':
            default:
                return [
                    'x' => (int)(($imageWidth - $watermarkWidth) / 2),
                    'y' => (int)(($imageHeight - $watermarkHeight) / 2)
                ];
        }
    }

    public function __destruct()
    {
        $this->clearCache();
    }

    public function setOpacity(int $opacity)
    {
        $this->watermarkOpacity = max(0, min(100, $opacity));
        return $this;
    }

    public function setPosition(string $position)
    {
        $this->watermarkPosition = $position;
        return $this;
    }

    public function setScale(float $scale)
    {
        $this->watermarkScale = max(0.1, min(1.0, $scale));
        return $this;
    }

    public function getWatermarkPath(): string
    {
        return $this->watermarkPath;
    }

    public function getScale(): float
    {
        return $this->watermarkScale;
    }

    public function getOpacity(): int
    {
        return $this->watermarkOpacity;
    }

    public function isConfigured(): bool
    {
        return file_exists($this->watermarkPath);
    }

    /**
     * Загрузка настроек из JSON файла (установленных через админку).
     */
    protected function loadSettings(): array
    {
        $path = storage_path('app/watermark_settings.json');
        if (file_exists($path)) {
            $json = json_decode(file_get_contents($path), true);
            if (is_array($json)) {
                return $json;
            }
        }
        return [];
    }
}

