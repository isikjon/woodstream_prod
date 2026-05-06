<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappPostingService
{
    protected ?string $apiUrl;
    protected ?string $idInstance;
    protected ?string $apiTokenInstance;
    protected ?string $groupId;

    public function __construct()
    {
        $this->apiUrl = config('services.whatsapp.api_url', 'https://api.green-api.com');
        $this->idInstance = trim(config('services.whatsapp.id_instance'));
        $this->apiTokenInstance = trim(config('services.whatsapp.api_token_instance'));
        $this->groupId = trim(config('services.whatsapp.group_id'));
    }

    public function isConfigured(): bool
    {
        return !empty($this->idInstance) && !empty($this->apiTokenInstance) && !empty($this->groupId);
    }

    /**
     * Проверяет, что WhatsApp-инстанс авторизован (сессия жива).
     * Возвращает true/false; при сбое связи — false.
     */
    public function isAuthorized(): bool
    {
        try {
            $url  = "{$this->apiUrl}/waInstance{$this->idInstance}/getStateInstance/{$this->apiTokenInstance}";
            $resp = Http::timeout(10)->get($url);
            $state = $resp->json('stateInstance');
            if ($state !== 'authorized') {
                Log::warning('[WhatsappPostingService] Instance not authorized', [
                    'stateInstance' => $state,
                    'id_instance'   => $this->idInstance,
                ]);
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            Log::error('[WhatsappPostingService] getStateInstance error: ' . $e->getMessage());
            return false;
        }
    }

    public function postText(string $text)
    {
        $url = "{$this->apiUrl}/waInstance{$this->idInstance}/sendMessage/{$this->apiTokenInstance}";
        return Http::timeout(60)->post($url, [
            'chatId' => $this->groupId,
            'message' => $text,
        ])->json();
    }

    public function postFile(string $filePath, string $caption = '')
    {
        $url = "{$this->apiUrl}/waInstance{$this->idInstance}/sendFileByUpload/{$this->apiTokenInstance}";
        $fullPath = $this->resolveLocalPath($filePath);

        if (!$fullPath || !file_exists($fullPath)) return ['error' => "File not found: {$filePath}"];

        try {
            $response = Http::timeout(300)
                ->attach('file', file_get_contents($fullPath), basename($fullPath))
                ->post($url, [
                    'chatId' => $this->groupId,
                    'caption' => $caption,
                ]);
            return $response->json();
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    public function postToGroup(string $text, array $imagePaths = [], array $videoPaths = []): array
    {
        // Pre-flight check — если WhatsApp-сессия не авторизована, API будет принимать
        // запросы и возвращать idMessage, но реально НИКУДА не отправлять.
        // Поэтому проверяем заранее и падаем с понятной ошибкой.
        if (!$this->isAuthorized()) {
            Log::error('[WhatsappPostingService] ABORT: instance notAuthorized — посты не доставляются до реавторизации QR');
            return [['error' => 'instance_not_authorized']];
        }

        $text = $this->normalizeText($text);
        $results = [];
        $generatedCollage = null;

        if (count($imagePaths) > 1) {
            $generatedCollage = $this->createCollage($imagePaths);
            if ($generatedCollage) {
                $imagePaths = [$generatedCollage];
            } else {
                // Фолбэк без "спама" десятком фото: оставляем только первое
                $imagePaths = [reset($imagePaths)];
            }
        }

        // В приоритете фото/коллаж (с подписью), затем остальные вложения
        $allMedia = array_merge($imagePaths, $videoPaths);

        if (empty($allMedia)) {
            if (!empty($text)) {
                $results[] = $this->postText($text);
            }
        } else {
            // Текст идет подписью к ПЕРВОМУ медиафайлу (коллажу)
            $firstMedia = array_shift($allMedia);
            $results[] = $this->postFile($firstMedia, $text);

            // Если остались другие файлы (например, видео), шлем их следом
            foreach ($allMedia as $media) {
                sleep(1);
                $results[] = $this->postFile($media);
            }
        }

        if ($generatedCollage) {
            $collageFullPath = $this->resolveLocalPath($generatedCollage);
            if ($collageFullPath && file_exists($collageFullPath)) {
                @unlink($collageFullPath);
            }
        }

        return $results;
    }

    protected function normalizeText(string $text): string
    {
        $text = str_replace(['<br>', '<br/>', '<br />', '<p>', '</p>'], ["\n", "\n", "\n", "\n", "\n"], $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/(^|[\\s\\(\\[])@([a-zA-Z0-9_]{3,})\\b/u', '$1https://t.me/$2/', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        return trim($text);
    }

    protected function createCollage(array $imagePaths): ?string
    {
        // Загружаем все картинки в нативных размерах — без даунскейла и без крампа.
        $sources = [];
        $maxSide = 0;
        foreach ($imagePaths as $path) {
            $fullPath = $this->resolveLocalPath($path);
            if (!$fullPath || !file_exists($fullPath)) continue;

            $imgData = @file_get_contents($fullPath);
            if ($imgData === false) continue;

            $source = @imagecreatefromstring($imgData);
            if (!$source) continue;

            $w = imagesx($source);
            $h = imagesy($source);
            if ($w <= 0 || $h <= 0) {
                imagedestroy($source);
                continue;
            }
            $sources[] = ['gd' => $source, 'w' => $w, 'h' => $h];
            $maxSide = max($maxSide, $w, $h);
        }

        if (count($sources) < 2) {
            foreach ($sources as $s) imagedestroy($s['gd']);
            return null;
        }

        try {
            // Квадратная ячейка = самая длинная сторона среди всех фото.
            // Любое фото влезает 1:1 без масштабирования, картинки шире/выше ячейки
            // получают fit-inside (zoom-out) с сохранением пропорций, без обрезки.
            $cellSize = $maxSide;
            $gap = 4;
            $count = count($sources);
            $cols = $count <= 2 ? 1 : ($count <= 4 ? 2 : ($count <= 9 ? 3 : (int) ceil(sqrt($count))));
            $rows = (int) ceil($count / $cols);

            $canvasWidth  = ($cols * $cellSize) + (($cols + 1) * $gap);
            $canvasHeight = ($rows * $cellSize) + (($rows + 1) * $gap);

            $canvas = imagecreatetruecolor($canvasWidth, $canvasHeight);
            $bg     = imagecolorallocate($canvas, 20, 20, 20);
            imagefill($canvas, 0, 0, $bg);

            foreach ($sources as $idx => $s) {
                if ($s['w'] <= $cellSize && $s['h'] <= $cellSize) {
                    $drawW = $s['w'];
                    $drawH = $s['h'];
                } else {
                    $ratio = min($cellSize / $s['w'], $cellSize / $s['h']);
                    $drawW = (int) floor($s['w'] * $ratio);
                    $drawH = (int) floor($s['h'] * $ratio);
                }

                $col   = $idx % $cols;
                $row   = intdiv($idx, $cols);
                $cellX = $gap + ($col * ($cellSize + $gap));
                $cellY = $gap + ($row * ($cellSize + $gap));

                // Блюр-фон под цветовую гамму фото (заменяет белые поля)
                $blurSmall = @imagecreatetruecolor(120, 120);
                if ($blurSmall) {
                    $sq = min($s['w'], $s['h']);
                    $sx = (int) floor(($s['w'] - $sq) / 2);
                    $sy = (int) floor(($s['h'] - $sq) / 2);
                    imagecopyresampled($blurSmall, $s['gd'], 0, 0, $sx, $sy, 120, 120, $sq, $sq);
                    for ($p = 0; $p < 8; $p++) {
                        imagefilter($blurSmall, IMG_FILTER_GAUSSIAN_BLUR);
                    }
                    imagefilter($blurSmall, IMG_FILTER_BRIGHTNESS, -15);
                    imagecopyresampled($canvas, $blurSmall, $cellX, $cellY, 0, 0, $cellSize, $cellSize, 120, 120);
                    imagedestroy($blurSmall);
                }

                $dstX = $cellX + (int) floor(($cellSize - $drawW) / 2);
                $dstY = $cellY + (int) floor(($cellSize - $drawH) / 2);

                if ($drawW === $s['w'] && $drawH === $s['h']) {
                    imagecopy($canvas, $s['gd'], $dstX, $dstY, 0, 0, $s['w'], $s['h']);
                } else {
                    imagecopyresampled($canvas, $s['gd'], $dstX, $dstY, 0, 0, $drawW, $drawH, $s['w'], $s['h']);
                }
                imagedestroy($s['gd']);
            }

            $filename   = 'wa_collage_' . time() . '_' . uniqid() . '.jpg';
            $savePath   = 'images/uploads/blog/' . $filename;
            $targetPath = public_path($savePath);

            if (!is_dir(dirname($targetPath))) {
                mkdir(dirname($targetPath), 0755, true);
            }

            imagejpeg($canvas, $targetPath, 95);
            imagedestroy($canvas);

            return $savePath;
        } catch (\Throwable $e) {
            Log::error('[WhatsappPostingService] Collage error: ' . $e->getMessage());
            return null;
        }
    }

    protected function resolveLocalPath(string $filePath): ?string
    {
        $normalized = str_replace('\\', '/', trim($filePath));
        if ($normalized === '') {
            return null;
        }

        $publicRoot = rtrim(str_replace('\\', '/', public_path()), '/');
        if (str_starts_with($normalized, $publicRoot . '/')) {
            return $normalized;
        }

        if (str_starts_with($normalized, '/')) {
            return file_exists($normalized)
                ? $normalized
                : public_path(ltrim($normalized, '/'));
        }

        return public_path(ltrim($normalized, '/'));
    }
}
