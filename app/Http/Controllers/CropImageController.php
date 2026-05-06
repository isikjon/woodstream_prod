<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\WatermarkService;

class CropImageController extends Controller
{
    protected $watermarkService;

    public function __construct(WatermarkService $watermarkService)
    {
        $this->watermarkService = $watermarkService;
    }

    public function uploadCroppedImage(Request $request)
    {
        try {
            $images = $request->input('images');
            $hasLegacy = $request->has('image');

            if ($images && is_array($images)) {
                return $this->uploadMultipleSizes($images);
            }

            if ($hasLegacy) {
                return $this->uploadLegacy($request);
            }

            return response()->json(['success' => false, 'error' => 'No image provided'], 400);
        } catch (\Exception $e) {
            \Log::error('Crop upload failed', [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    protected function uploadMultipleSizes(array $images): \Illuminate\Http\JsonResponse
    {
        $sizes = config('product_images.sizes', []);
        $publicPath = public_path('images/uploads');
        $originalsPath = public_path('images/uploads/originals');
        $baseId = uniqid() . '_' . time();

        if (!file_exists($publicPath)) {
            mkdir($publicPath, 0755, true);
        }
        if (!file_exists($originalsPath)) {
            mkdir($originalsPath, 0755, true);
        }

        $avatarSizes = [];
        $productPath = null;
        $originalProductPath = null;

        foreach ($sizes as $key => $config) {
            $base64 = $images[$key] ?? null;
            if (!$base64) {
                continue;
            }

            $imageData = preg_replace('/^data:image\/\w+;base64,/', '', $base64);
            $decoded = base64_decode($imageData);
            if (!$decoded) {
                continue;
            }

            $filename = $baseId . '_' . $key . '.jpg';
            $origPath = $originalsPath . '/' . $filename;
            file_put_contents($origPath, $decoded);

            $watermarkedPath = $publicPath . '/' . $filename;
            copy($origPath, $watermarkedPath);

            if (config('watermark.enabled', true)) {
                $this->watermarkService->applyWatermark($watermarkedPath);
            }

            $relativePath = 'images/uploads/' . $filename;
            $avatarSizes[$key] = '/' . $relativePath;
            if ($key === 'product') {
                $productPath = $relativePath;
                $originalProductPath = 'images/uploads/originals/' . $filename;
            }
        }

        if (empty($avatarSizes)) {
            return response()->json(['success' => false, 'error' => 'No valid images'], 400);
        }

        $path = $productPath ?? reset($avatarSizes);
        $path = ltrim($path, '/');

        return response()->json([
            'success' => true,
            'path' => $path,
            'url' => asset($path),
            'avatar_sizes' => $avatarSizes,
            'original_path' => $originalProductPath,
        ]);
    }

    /**
     * Прямая загрузка файлов без кропинга (для галереи).
     * Сохраняет оригинал + версию с watermark, не изменяя размеры/пропорции.
     */
    public function uploadDirect(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $file = $request->file('image');
            if (!$file || !$file->isValid()) {
                return response()->json(['success' => false, 'error' => 'No valid file provided'], 400);
            }

            $publicPath = public_path('images/uploads');
            $originalsPath = public_path('images/uploads/originals');

            if (!file_exists($publicPath)) {
                mkdir($publicPath, 0755, true);
            }
            if (!file_exists($originalsPath)) {
                mkdir($originalsPath, 0755, true);
            }

            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $filename = uniqid() . '_' . time() . '.' . $ext;

            // Сохраняем оригинал
            $file->move($originalsPath, $filename);

            // Копируем для версии с watermark
            copy($originalsPath . '/' . $filename, $publicPath . '/' . $filename);

            // Применяем watermark
            if (config('watermark.enabled', true)) {
                $this->watermarkService->applyWatermark($publicPath . '/' . $filename);
            }

            $relativePath = 'images/uploads/' . $filename;
            $originalRelativePath = 'images/uploads/originals/' . $filename;

            return response()->json([
                'success' => true,
                'path' => $relativePath,
                'url' => asset($relativePath),
                'original_path' => $originalRelativePath,
                'original_url' => asset($originalRelativePath),
                'filename' => $filename,
            ]);
        } catch (\Exception $e) {
            \Log::error('Direct upload failed', [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    protected function uploadLegacy(Request $request): \Illuminate\Http\JsonResponse
    {
        $base64Image = $request->input('image');
        if (!$base64Image) {
            return response()->json(['success' => false, 'error' => 'No image provided'], 400);
        }

        $publicPath = public_path('images/uploads');
        $originalsPath = public_path('images/uploads/originals');

        if (!file_exists($publicPath)) {
            mkdir($publicPath, 0755, true);
        }
        if (!file_exists($originalsPath)) {
            mkdir($originalsPath, 0755, true);
        }

        $filename = uniqid() . '_' . time() . '.jpg';
        $imageData = preg_replace('/^data:image\/\w+;base64,/', '', $base64Image);
        $decodedImage = base64_decode($imageData);

        if (!$decodedImage) {
            return response()->json(['success' => false, 'error' => 'Invalid image data'], 400);
        }

        $originalPath = $originalsPath . '/' . $filename;
        file_put_contents($originalPath, $decodedImage);

        $watermarkedPath = $publicPath . '/' . $filename;
        copy($originalPath, $watermarkedPath);

        if (config('watermark.enabled', true)) {
            $result = $this->watermarkService->applyWatermark($watermarkedPath);
            if (!$result) {
                return response()->json([
                    'success' => false,
                    'error' => 'Watermark failed. Run: php artisan watermark:check'
                ], 500);
            }
        }

        $relativePath = 'images/uploads/' . $filename;
        $relativeOriginalPath = 'images/uploads/originals/' . $filename;

        return response()->json([
            'success' => true,
            'path' => $relativePath,
            'url' => asset($relativePath),
            'original_path' => $relativeOriginalPath,
            'original_url' => asset($relativeOriginalPath),
            'filename' => $filename
        ]);
    }
}
