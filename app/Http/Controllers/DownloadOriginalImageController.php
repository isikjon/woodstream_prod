<?php

namespace App\Http\Controllers;

use App\Models\OldProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class DownloadOriginalImageController extends Controller
{
    /**
     * Скачать ZIP с оригиналами фото выбранных товаров (главное + галерея, без ватермарков).
     * IDs передаются через session ключ download_product_originals_ids (массив).
     */
    public function downloadOriginalsZip(Request $request)
    {
        $ids = session('download_product_originals_ids', []);
        if (empty($ids) && $request->has('ids')) {
            $ids = array_filter(array_map('intval', explode(',', $request->query('ids', ''))));
        }
        if (!is_array($ids) || count($ids) === 0) {
            abort(400, 'Выберите один или несколько товаров и нажмите «Скачать фото».');
        }

        $products = OldProduct::whereIn('id', $ids)->get();
        if ($products->isEmpty()) {
            session()->forget('download_product_originals_ids');
            abort(404, 'Товары не найдены.');
        }

        $zip = new ZipArchive();
        $zipPath = sys_get_temp_dir() . '/product-originals-' . uniqid() . '.zip';

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Не удалось создать архив.');
        }

        $addedCount = 0;
        foreach ($products as $product) {
            $prefix = $product->id . '_' . \Str::slug(mb_substr($product->name ?? 'product', 0, 40));
            $paths = $this->collectImagePaths($product);
            $n = 0;
            foreach ($paths as $relativePath) {
                $fullPath = public_path(ltrim($relativePath, '/'));
                if (!is_file($fullPath)) {
                    continue;
                }
                $ext = pathinfo($fullPath, PATHINFO_EXTENSION) ?: 'jpg';
                $zipName = $n === 0
                    ? $prefix . '/avatar.' . $ext
                    : $prefix . '/gallery_' . $n . '.' . $ext;
                $zip->addFile($fullPath, $zipName);
                $n++;
                $addedCount++;
            }
        }

        if ($addedCount === 0) {
            $zip->close();
            @unlink($zipPath);
            session()->forget('download_product_originals_ids');
            abort(404, 'У выбранных товаров нет доступных фото для скачивания.');
        }

        $closed = $zip->close();

        if (!$closed || !file_exists($zipPath)) {
            @unlink($zipPath);
            session()->forget('download_product_originals_ids');
            abort(500, 'Не удалось создать архив.');
        }

        session()->forget('download_product_originals_ids');

        $downloadName = 'product-photos-originals-' . date('Y-m-d-His') . '.zip';
        $fileSize = filesize($zipPath);

        $response = new \Symfony\Component\HttpFoundation\StreamedResponse(function () use ($zipPath) {
            $handle = fopen($zipPath, 'rb');
            while (!feof($handle)) {
                echo fread($handle, 8192);
                flush();
            }
            fclose($handle);
            @unlink($zipPath);
        }, 200, [
            'Content-Type'              => 'application/zip',
            'Content-Disposition'       => 'attachment; filename="' . $downloadName . '"',
            'Content-Length'            => $fileSize,
            'Cache-Control'             => 'no-cache, no-store, must-revalidate',
            'Pragma'                    => 'no-cache',
            'Expires'                   => '0',
        ]);

        return $response;
    }

    /**
     * Собрать пути к фото товара: сначала оригиналы, fallback на ватермарк-версии.
     * @return string[] относительные пути
     */
    protected function collectImagePaths(OldProduct $product): array
    {
        $paths = [];
        $base = 'images/uploads/';
        $origBase = 'images/uploads/originals/';

        // Главное фото
        $avatarCandidates = [];
        if ($product->original_avatar) {
            $avatarCandidates[] = ltrim(str_replace('\\', '/', $product->original_avatar), '/');
        }
        if ($product->avatar) {
            $a = str_replace('\\', '/', ltrim($product->avatar, '/'));
            $origDerived = str_contains($a, $base) ? str_replace($base, $origBase, $a) : $origBase . basename($a);
            $avatarCandidates[] = $origDerived;
            $avatarCandidates[] = $a;
        }
        foreach ($avatarCandidates as $candidate) {
            if (is_file(public_path($candidate))) {
                $paths[] = $candidate;
                break;
            }
        }

        // Галерея
        $images = is_string($product->images) ? json_decode($product->images, true) : $product->images;
        $originals = is_string($product->original_images) ? json_decode($product->original_images, true) : $product->original_images;
        if (!is_array($images)) {
            $images = [];
        }
        if (!is_array($originals)) {
            $originals = [];
        }
        foreach ($images as $i => $img) {
            $candidates = [];
            if (!empty($originals[$i])) {
                $candidates[] = ltrim(str_replace('\\', '/', $originals[$i]), '/');
            }
            if ($img) {
                $img = str_replace('\\', '/', ltrim($img, '/'));
                $origDerived = str_contains($img, $base) ? str_replace($base, $origBase, $img) : $origBase . basename($img);
                $candidates[] = $origDerived;
                $candidates[] = $img;
            }
            foreach ($candidates as $candidate) {
                if (is_file(public_path($candidate))) {
                    $paths[] = $candidate;
                    break;
                }
            }
        }

        return $paths;
    }
    public function downloadAvatar($id)
    {
        $product = OldProduct::findOrFail($id);
        
        if (!$product->original_avatar) {
            abort(404, 'Original image not found');
        }

        $path = public_path($product->original_avatar);
        
        if (!file_exists($path)) {
            abort(404, 'File not found');
        }

        $filename = basename($product->original_avatar);
        $productName = \Str::slug($product->name);
        $downloadName = "{$productName}-avatar-original.jpg";

        return response()->download($path, $downloadName, [
            'Content-Type' => 'image/jpeg',
        ]);
    }

    public function downloadGalleryImage($id, $index)
    {
        $product = OldProduct::findOrFail($id);
        
        \Log::info('Download gallery image request', [
            'product_id' => $id,
            'index' => $index,
            'original_images' => $product->original_images,
            'original_images_type' => gettype($product->original_images),
        ]);
        
        if (!$product->original_images) {
            \Log::error('No original images found for product', ['product_id' => $id]);
            abort(404, 'Original images not available for this product');
        }
        
        $originalImages = is_string($product->original_images) 
            ? json_decode($product->original_images, true) 
            : $product->original_images;
        
        if (!is_array($originalImages) || !isset($originalImages[$index])) {
            \Log::error('Original image not found at index', [
                'product_id' => $id,
                'index' => $index,
                'available_count' => is_array($originalImages) ? count($originalImages) : 0
            ]);
            abort(404, 'Original image not found at index ' . $index);
        }

        $imagePath = $originalImages[$index];
        
        if (empty($imagePath)) {
            \Log::error('Empty image path', ['product_id' => $id, 'index' => $index]);
            abort(404, 'Original image path is empty');
        }
        
        $path = public_path($imagePath);
        
        \Log::info('Attempting to download file', [
            'imagePath' => $imagePath,
            'fullPath' => $path,
            'exists' => file_exists($path)
        ]);
        
        if (!file_exists($path)) {
            \Log::error('File not found on disk', [
                'path' => $path,
                'imagePath' => $imagePath
            ]);
            abort(404, 'File not found: ' . basename($imagePath));
        }

        $filename = basename($imagePath);
        $productName = \Str::slug($product->name);
        $downloadName = "{$productName}-gallery-{$index}-original.jpg";

        return response()->download($path, $downloadName, [
            'Content-Type' => 'image/jpeg',
        ]);
    }

    public function downloadByPath($id, Request $request)
    {
        $product = OldProduct::findOrFail($id);
        $imagePath = $request->query('path');
        
        \Log::info('Download by path request', [
            'product_id' => $id,
            'path' => $imagePath,
        ]);
        
        if (empty($imagePath)) {
            \Log::error('No path provided');
            abort(400, 'Image path is required');
        }
        
        $normalizedPath = str_replace('\\', '/', $imagePath);
        if (!str_starts_with($normalizedPath, '/')) {
            $normalizedPath = '/' . $normalizedPath;
        }
        
        $fullPath = public_path($normalizedPath);
        
        \Log::info('Attempting to download file by path', [
            'imagePath' => $imagePath,
            'normalizedPath' => $normalizedPath,
            'fullPath' => $fullPath,
            'exists' => file_exists($fullPath)
        ]);
        
        if (!file_exists($fullPath)) {
            \Log::error('File not found by path', [
                'path' => $fullPath,
                'imagePath' => $imagePath
            ]);
            abort(404, 'File not found: ' . basename($imagePath));
        }
        
        $filename = basename($imagePath);
        $productName = \Str::slug($product->name);
        $downloadName = "{$productName}-original-{$filename}";

        return response()->download($fullPath, $downloadName, [
            'Content-Type' => 'image/jpeg',
        ]);
    }
}

