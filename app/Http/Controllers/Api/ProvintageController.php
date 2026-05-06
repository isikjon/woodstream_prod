<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OldProduct;
use App\Services\WatermarkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ProvintageController extends Controller
{
    /**
     * GET /api/provintage/products
     * Список товаров с ссылками на оригинальные/ватермаркированные изображения.
     *
     * Параметры:
     *  - page (int) — страница пагинации
     *  - per_page (int) — товаров на страницу (макс. 100)
     *  - availability (string) — фильтр: 'available','sold','all' (по умолчанию 'available')
     *  - updated_after (string) — только товары, обновлённые после даты (Y-m-d)
     */
    public function products(Request $request)
    {
        $perPage = min((int) $request->get('per_page', 50), 100);
        $availability = $request->get('availability', 'available');
        $updatedAfter = $request->get('updated_after');

        $query = OldProduct::query()
            ->select([
                'id', 'name', 'slug', 'model', 'description', 'size',
                'price', 'special', 'availability', 'online', 'status',
                'avatar', 'images', 'original_avatar', 'original_images',
                'city_id', 'id_country', 'century',
                'created_at', 'updated_at',
            ])
            ->with(['categories:id,name', 'city:id,name', 'country:id,name', 'materials:id,name']);

        // Фильтр по статусу
        if ($availability === 'available') {
            $query->where('online', 1)->whereIn('availability', [7, 8, 10]);
        } elseif ($availability === 'sold') {
            $query->where('availability', 5);
        }
        // 'all' — без фильтра

        // Фильтр по дате обновления
        if ($updatedAfter) {
            $query->where('updated_at', '>=', $updatedAfter);
        }

        $products = $query->orderBy('id', 'desc')->paginate($perPage);

        $apiKey = config('provintage.api_key');
        $baseUrl = rtrim(config('app.url'), '/');

        return response()->json([
            'success' => true,
            'data' => $products->map(function ($product) use ($apiKey, $baseUrl) {
                return $this->formatProduct($product, $apiKey, $baseUrl);
            }),
            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    /**
     * GET /api/provintage/products/{id}
     * Один товар с полной информацией.
     */
    public function product(Request $request, int $id)
    {
        $product = OldProduct::with(['categories:id,name', 'city:id,name', 'country:id,name', 'materials:id,name'])
            ->find($id);

        if (!$product) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        $apiKey = config('provintage.api_key');
        $baseUrl = rtrim(config('app.url'), '/');

        return response()->json([
            'success' => true,
            'data' => $this->formatProduct($product, $apiKey, $baseUrl),
        ]);
    }

    /**
     * GET /api/provintage/image
     * Отдаёт изображение: оригинал (без ватермарки) или с ватермаркой Провинтажа.
     *
     * Параметры:
     *  - path (string) — путь к изображению (relative, e.g. "images/uploads/photo.jpg")
     *  - mode (string) — 'original' или 'watermarked' (по умолчанию из конфига)
     */
    public function image(Request $request)
    {
        $path = $request->get('path');
        if (!$path) {
            return response()->json(['error' => 'Parameter "path" is required'], 400);
        }

        // Защита от path traversal
        $path = str_replace(['..', "\0"], '', $path);
        $path = ltrim($path, '/');

        $mode = $request->get('mode', config('provintage.image_mode', 'watermarked'));

        // Ищем оригинал
        $originalPath = $this->resolveOriginalPath($path);
        if (!$originalPath || !file_exists($originalPath)) {
            // Fallback: пробуем отдать файл как есть (с ватермаркой Вудстрим)
            $directPath = public_path($path);
            if (file_exists($directPath)) {
                return $this->serveFile($directPath);
            }
            return response()->json(['error' => 'Image not found'], 404);
        }

        if ($mode === 'original') {
            return $this->serveFile($originalPath);
        }

        // Режим 'watermarked' — накладываем ватермарку Провинтажа на лету
        return $this->serveWithProvintageWatermark($originalPath);
    }

    /**
     * Форматирует товар для API ответа.
     */
    protected function formatProduct(OldProduct $product, string $apiKey, string $baseUrl): array
    {
        $imageBaseUrl = "{$baseUrl}/api/provintage/image?api_key={$apiKey}";

        // Формируем ссылки на изображения
        $avatarUrl = null;
        $avatarOriginal = $product->original_avatar ?? $product->avatar;
        if ($avatarOriginal) {
            $avatarPath = ltrim($avatarOriginal, '/');
            $avatarUrl = "{$imageBaseUrl}&path={$avatarPath}";
        }

        $galleryUrls = [];
        $galleryOriginals = $product->original_images;
        $galleryImages = is_array($product->images) ? $product->images : json_decode($product->images ?? '[]', true);

        // Предпочитаем оригиналы, fallback на обычные
        $imageList = !empty($galleryOriginals) ? $galleryOriginals : ($galleryImages ?: []);
        foreach ($imageList as $img) {
            if ($img) {
                $imgPath = ltrim($img, '/');
                $galleryUrls[] = "{$imageBaseUrl}&path={$imgPath}";
            }
        }

        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'model' => $product->model,
            'description' => strip_tags($product->description ?? ''),
            'size' => $product->size,
            'price' => $product->price,
            'special_price' => $product->special,
            'availability' => $this->formatAvailability($product->availability),
            'century' => $product->century,
            'categories' => $product->categories->pluck('name')->toArray(),
            'materials' => $product->materials->pluck('name')->toArray(),
            'city' => $product->city?->name,
            'country' => $product->country?->name,
            'avatar' => $avatarUrl,
            'gallery' => $galleryUrls,
            'created_at' => $product->created_at?->toIso8601String(),
            'updated_at' => $product->updated_at?->toIso8601String(),
        ];
    }

    protected function formatAvailability(?int $availability): string
    {
        return match ($availability) {
            7 => 'available',
            5 => 'sold',
            8 => 'custom_order',
            9 => 'reserved',
            10 => 'coming_soon',
            11 => 'restoration',
            default => 'unknown',
        };
    }

    /**
     * Находит путь к оригиналу изображения (без ватермарки).
     */
    protected function resolveOriginalPath(string $relativePath): ?string
    {
        // 1. Если путь уже содержит "originals/" — используем как есть
        $fullPath = public_path($relativePath);
        if (str_contains($relativePath, '/originals/') && file_exists($fullPath)) {
            return $fullPath;
        }

        // 2. Пробуем найти в папке originals
        $filename = basename($relativePath);
        $originalsPath = public_path('images/uploads/originals/' . $filename);
        if (file_exists($originalsPath)) {
            return $originalsPath;
        }

        // 3. Пробуем заменить uploads/ на uploads/originals/
        $altPath = str_replace('images/uploads/', 'images/uploads/originals/', $relativePath);
        $altFullPath = public_path($altPath);
        if (file_exists($altFullPath)) {
            return $altFullPath;
        }

        return null;
    }

    /**
     * Накладывает ватермарку Провинтажа и отдаёт результат.
     */
    protected function serveWithProvintageWatermark(string $originalPath)
    {
        $cacheDir = storage_path('app/provintage_cache');
        if (!file_exists($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }

        $filename = basename($originalPath);
        $cacheKey = md5($originalPath . filemtime($originalPath) . config('provintage.watermark_scale') . config('provintage.watermark_opacity'));
        $ext = strtolower(pathinfo($originalPath, PATHINFO_EXTENSION));
        $cachedPath = "{$cacheDir}/{$cacheKey}.{$ext}";

        // Если есть кэш — отдаём
        if (file_exists($cachedPath)) {
            return $this->serveFile($cachedPath, $filename);
        }

        // Копируем оригинал во временный файл
        $tempPath = "{$cacheDir}/tmp_{$cacheKey}.{$ext}";
        copy($originalPath, $tempPath);

        // Создаём WatermarkService с настройками Провинтажа
        $watermarkService = app(WatermarkService::class);

        // Подменяем путь к ватермарке на Провинтажевую
        $provWatermarkPath = config('provintage.watermark_path');
        if (!file_exists($provWatermarkPath)) {
            // Fallback: отдаём оригинал без ватермарки
            rename($tempPath, $cachedPath);
            return $this->serveFile($cachedPath, $filename);
        }

        // Создаём отдельный экземпляр сервиса для Провинтажа
        $provService = new \App\Services\ProvintageWatermarkService(
            $provWatermarkPath,
            config('provintage.watermark_scale', 0.7),
            config('provintage.watermark_opacity', 50)
        );

        $provService->applyWatermark($tempPath);
        rename($tempPath, $cachedPath);

        return $this->serveFile($cachedPath, $filename);
    }

    /**
     * Отправляет файл в ответ с правильными заголовками.
     */
    protected function serveFile(string $path, ?string $filename = null)
    {
        $filename = $filename ?? basename($path);
        $mime = mime_content_type($path);

        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
