<?php

namespace App\Observers;

use App\Models\OldProduct;
use App\Services\WatermarkService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;

class ProductImageObserver
{
    protected $watermarkService;

    public function __construct(WatermarkService $watermarkService)
    {
        $this->watermarkService = $watermarkService;
    }

    public function saving(OldProduct $product)
    {
        $imagesChanged = false;

        if ($product->isDirty('avatar') && $product->avatar) {
            $this->applyWatermarkToImage($product->avatar);
            $imagesChanged = true;
        }

        if ($product->isDirty('images') && $product->images) {
            $images = is_string($product->images) ? json_decode($product->images, true) : $product->images;

            if (is_array($images)) {
                foreach ($images as $image) {
                    if ($image) {
                        $this->applyWatermarkToImage($image);
                    }
                }
            }
            $imagesChanged = true;
        }

        if ($product->isDirty('online')) {
            $this->clearSearchCache();
        }

        if ($imagesChanged) {
            $this->updateBotCache();
        }
    }

    public function saved(OldProduct $product)
    {
        if ($product->wasChanged(['avatar', 'images', 'name', 'price', 'availability'])) {
            $this->updateBotCache();
        }
    }

    protected function updateBotCache(): void
    {
        try {
            $botUrl = config('app.bot_cache_update_url', 'https://bot.woodstream.online/api/cache/update');

            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'timeout' => 1,
                    'ignore_errors' => true,
                ],
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ],
            ]);

            @file_get_contents($botUrl, false, $context);
        } catch (\Exception $e) {
        }
    }

    protected function applyWatermarkToImage(string $imagePath)
    {
        if (strpos($imagePath, 'http') === 0) {
            return;
        }

        $normalizedPath = str_replace('\\', '/', $imagePath);
        $normalizedPath = preg_replace('#https?://[^/]+#', '', $normalizedPath);
        $normalizedPath = preg_replace('#/+#', '/', $normalizedPath);
        if (!str_starts_with($normalizedPath, '/')) {
            $normalizedPath = '/' . $normalizedPath;
        }

        if (str_starts_with($normalizedPath, '/images/uploads/')) {
            return;
        }

        $fullPath = public_path(ltrim($normalizedPath, '/'));

        if (!file_exists($fullPath)) {
            $fullPath = storage_path('app/public/' . ltrim($normalizedPath, '/'));
        }

        if (file_exists($fullPath)) {
            $this->watermarkService->applyWatermark($fullPath);
        }
    }

    protected function clearSearchCache(): void
    {
        Cache::forget('header_categories');
        Cache::forget('search_popular');
        Cache::forget('fil_cat_v3');
        Cache::forget('fil_sty_v3');
        Cache::forget('fil_mat_v3');
        Cache::forget('fil_cit_v3');
        Cache::forget('fil_cou_v3');
        Cache::forget('fil_mgr_v3');
        Cache::forget('widget_chat_stats');
    }
}

