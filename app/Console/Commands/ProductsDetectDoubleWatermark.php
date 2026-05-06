<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;

class ProductsDetectDoubleWatermark extends Command
{
    protected $signature = 'products:detect-double-watermark
                            {--ids-only : Вывести только ID через пробел (для xargs)}
                            {--limit=0 : Макс. товаров (0 = все)}
                            {--batch=200 : Размер пакета}
                            {--mean=220 : Порог средней яркости центра (выше = подозрение)}
                            {--std-center=35 : Макс. разброс в центре (ниже = подозрение)}
                            {--std-corners-min=55 : Мин. разброс в углах (ниже = не считаем ватермарком)}
                            {--ratio=0.5 : Центр должен быть во столько раз ровнее углов (std_center <= ratio * std_corners)}';

    protected $description = 'Найти товары с двойным/массивным ватермарком по аватару (центр яркий и ровный, углы с текстурой)';

    /** Центральная область: доля от ширины/высоты */
    protected float $centerRegion = 0.55;

    /** Углы: доля от ширины/высоты с каждого края (например 0.22 = 22%) */
    protected float $cornerRegion = 0.22;

    /** Шаг сэмплирования пикселей */
    protected int $sampleStep = 4;

    public function handle(): int
    {
        $idsOnly = $this->option('ids-only');
        $limit = (int) $this->option('limit');
        $batch = (int) $this->option('batch');
        $meanThreshold = (int) $this->option('mean');
        $stdCenterMax = (int) $this->option('std-center');
        $stdCornersMin = (int) $this->option('std-corners-min');
        $ratioThreshold = (float) $this->option('ratio');

        $query = OldProduct::whereNotNull('avatar')
            ->where('avatar', '!=', '')
            ->orderBy('id');

        $total = (clone $query)->count();
        if ($limit > 0) {
            $query->limit($limit);
        }

        if (!$idsOnly) {
            $this->info('=== ДЕТЕКЦИЯ ДВОЙНОГО/МАССИВНОГО ВАТЕРМАРКА (по аватару) ===');
            $this->info("Товаров с аватаром: {$total}");
            $this->info("Центр: яркость > {$meanThreshold}, разброс < {$stdCenterMax}");
            $this->info("Углы: разброс >= {$stdCornersMin}, центр ровнее углов (коэф. {$ratioThreshold})");
            $this->newLine();
        }

        $suspected = [];
        $bar = $idsOnly ? null : $this->output->createProgressBar($total);
        if ($bar) {
            $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%%');
            $bar->start();
        }

        $query->chunk($batch, function ($products) use (&$suspected, $meanThreshold, $stdCenterMax, $stdCornersMin, $ratioThreshold, $bar) {
            foreach ($products as $product) {
                if ($this->avatarLooksDoubleWatermarked($product, $meanThreshold, $stdCenterMax, $stdCornersMin, $ratioThreshold)) {
                    $suspected[] = ['id' => $product->id, 'articul' => $product->model ?? ''];
                }
                if ($bar) {
                    $bar->advance();
                }
            }
            gc_collect_cycles();
        });

        if ($bar) {
            $bar->finish();
            $this->newLine(2);
        }

        if (empty($suspected)) {
            if (!$idsOnly) {
                $this->info('Подозрительных товаров не найдено.');
            }
            return Command::SUCCESS;
        }

        if ($idsOnly) {
            $this->line(implode(' ', array_column($suspected, 'id')));
            return Command::SUCCESS;
        }

        $this->warn('Найдено подозрительных (по аватару): ' . count($suspected));
        $this->newLine();
        $this->info('ID и артикул для переобработки с оригиналов:');
        foreach ($suspected as $item) {
            $this->line(sprintf('  ID %s — артикул %s', $item['id'], $item['articul'] ?: '(нет)'));
        }
        $ids = array_column($suspected, 'id');
        $this->newLine();
        $this->comment('Пример переобработки одного: php artisan watermark:apply-all --products --from-originals --product=' . $ids[0]);
        $this->comment('Или пакетно: for id in ' . implode(' ', array_slice($ids, 0, 5)) . '; do php artisan watermark:apply-all --products --from-originals --product=$id; done');

        return Command::SUCCESS;
    }

    /**
     * Подозрение на массивный/двойной ватермарк: центр яркий и очень ровный (белая плашка),
     * при этом углы сохраняют текстуру фото — так бывает, когда по центру наложен огромный ватермарк.
     * Отсекаются: обычные фото (центр с текстурой), полностью белые кадры (углы тоже ровные).
     */
    protected function avatarLooksDoubleWatermarked(
        OldProduct $product,
        int $meanThreshold,
        int $stdCenterMax,
        int $stdCornersMin,
        float $ratioThreshold
    ): bool {
        $path = $this->resolveFilePath($product->avatar);
        if (!$path || !is_file($path)) {
            return false;
        }

        $info = @getimagesize($path);
        if (!$info) {
            return false;
        }

        $width = $info[0];
        $height = $info[1];
        $type = $info[2];

        $image = $this->loadImage($path, $type);
        if (!$image) {
            return false;
        }

        $step = $this->sampleStep;

        // Центр: центр кадра (centerRegion % по ширине и высоте)
        $cw = (int) ($width * $this->centerRegion);
        $ch = (int) ($height * $this->centerRegion);
        $cx0 = (int) (($width - $cw) / 2);
        $cy0 = (int) (($height - $ch) / 2);

        $centerLum = [];
        for ($y = $cy0; $y < $cy0 + $ch; $y += $step) {
            for ($x = $cx0; $x < $cx0 + $cw; $x += $step) {
                $rgb = @imagecolorat($image, $x, $y);
                if ($rgb === false) continue;
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $centerLum[] = (int) (($r + $g + $b) / 3);
            }
        }

        // Углы: четыре прямоугольника по углам (cornerRegion от размера)
        $cornerLum = [];
        $cornerW = (int) ($width * $this->cornerRegion);
        $cornerH = (int) ($height * $this->cornerRegion);
        $corners = [
            [0, 0],
            [$width - $cornerW, 0],
            [0, $height - $cornerH],
            [$width - $cornerW, $height - $cornerH],
        ];
        foreach ($corners as [$px0, $py0]) {
            for ($y = $py0; $y < $py0 + $cornerH; $y += $step) {
                if ($y < 0 || $y >= $height) continue;
                for ($x = $px0; $x < $px0 + $cornerW; $x += $step) {
                    if ($x < 0 || $x >= $width) continue;
                    $rgb = @imagecolorat($image, $x, $y);
                    if ($rgb === false) continue;
                    $r = ($rgb >> 16) & 0xFF;
                    $g = ($rgb >> 8) & 0xFF;
                    $b = $rgb & 0xFF;
                    $cornerLum[] = (int) (($r + $g + $b) / 3);
                }
            }
        }

        imagedestroy($image);

        if (count($centerLum) < 10 || count($cornerLum) < 10) {
            return false;
        }

        $meanCenter = array_sum($centerLum) / count($centerLum);
        $stdCenter = $this->std($centerLum);
        $stdCorners = $this->std($cornerLum);

        // Центр: очень яркий и очень ровный (как белая плашка)
        if ($meanCenter < $meanThreshold || $stdCenter > $stdCenterMax) {
            return false;
        }
        // Углы: должна быть текстура (не сплошной белый фон по всему кадру)
        if ($stdCorners < $stdCornersMin) {
            return false;
        }
        // Центр заметно ровнее углов — типично для ватермарка по центру
        if ($stdCenter > $ratioThreshold * $stdCorners) {
            return false;
        }

        return true;
    }

    protected function std(array $values): float
    {
        $n = count($values);
        if ($n < 2) return 0.0;
        $mean = array_sum($values) / $n;
        $variance = 0;
        foreach ($values as $v) {
            $variance += ($v - $mean) ** 2;
        }
        $variance /= $n;
        return sqrt($variance);
    }

    protected function loadImage(string $path, int $type)
    {
        return match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_GIF => @imagecreatefromgif($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };
    }

    protected function resolveFilePath(?string $imagePath): ?string
    {
        if (empty($imagePath) || str_starts_with($imagePath, 'http')) {
            return null;
        }

        $normalized = str_replace('\\', '/', $imagePath);
        $normalized = ltrim($normalized, '/');

        $fullPath = public_path($normalized);
        if (file_exists($fullPath)) {
            return $fullPath;
        }

        $fullPath = storage_path('app/public/' . $normalized);
        if (file_exists($fullPath)) {
            return $fullPath;
        }

        return null;
    }
}
