<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\OldProduct;

class GalleryAutoSaveController extends Controller
{
    public function addImage($id, Request $request)
    {
        try {
            $product = OldProduct::findOrFail($id);
            
            $imagePath = $request->input('path');
            $originalPath = $request->input('original_path');
            
            if (!$imagePath) {
                return response()->json(['success' => false, 'error' => 'No image path'], 400);
            }
            
            $currentImages = [];
            if ($product->images) {
                if (is_array($product->images)) {
                    $currentImages = $product->images;
                } else {
                    $decoded = json_decode($product->images, true);
                    $currentImages = $decoded ?: [];
                }
            }
            
            $currentOriginalImages = [];
            if ($product->original_images) {
                if (is_array($product->original_images)) {
                    $currentOriginalImages = $product->original_images;
                } else {
                    $decoded = json_decode($product->original_images, true);
                    $currentOriginalImages = $decoded ?: [];
                }
            }
            
            $normalizedPath = '/' . ltrim($imagePath, '/');
            $currentImages[] = $normalizedPath;
            
            if ($originalPath) {
                $normalizedOriginalPath = '/' . ltrim($originalPath, '/');
                $currentOriginalImages[] = $normalizedOriginalPath;
            } else {
                $currentOriginalImages[] = null;
            }
            
            // Не используем json_encode! Модель имеет cast 'array'
            $product->images = array_values($currentImages);
            $product->original_images = array_values($currentOriginalImages);
            $product->save();
            
            \Log::info('Gallery image auto-saved', [
                'product_id' => $id,
                'path' => $normalizedPath,
                'total_images' => count($currentImages)
            ]);
            
            return response()->json([
                'success' => true,
                'images' => $currentImages,
                'original_images' => $currentOriginalImages,
                'total' => count($currentImages)
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Gallery auto-save failed', [
                'error' => $e->getMessage(),
                'product_id' => $id
            ]);
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function deleteAvatar($id)
    {
        try {
            $product = OldProduct::findOrFail($id);
            
            if ($product->avatar) {
                $oldAvatarPath = public_path(ltrim($product->avatar, '/'));
                if (file_exists($oldAvatarPath)) {
                    @unlink($oldAvatarPath);
                    \Log::info('✅ Avatar file deleted:', ['path' => $oldAvatarPath]);
                }
            }
            
            if ($product->original_avatar) {
                $oldOriginalPath = public_path(ltrim($product->original_avatar, '/'));
                if (file_exists($oldOriginalPath)) {
                    @unlink($oldOriginalPath);
                    \Log::info('✅ Original avatar file deleted:', ['path' => $oldOriginalPath]);
                }
            }
            
            $product->avatar = null;
            $product->original_avatar = null;
            $product->save();
            
            \Log::info('✅ Avatar auto-deleted', ['product_id' => $id]);
            
            return response()->json(['success' => true]);
            
        } catch (\Exception $e) {
            \Log::error('Avatar auto-delete failed', [
                'error' => $e->getMessage(),
                'product_id' => $id
            ]);
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function deleteImage($id, Request $request)
    {
        try {
            $product = OldProduct::findOrFail($id);
            
            $imageUrl = $request->input('url');
            if (!$imageUrl) {
                return response()->json(['success' => false, 'error' => 'No image URL'], 400);
            }
            
            $normalizedUrl = str_replace('\\', '/', $imageUrl);
            $normalizedUrl = preg_replace('#https?://[^/]+#', '', $normalizedUrl);
            $normalizedUrl = preg_replace('#/+#', '/', $normalizedUrl);
            if (!str_starts_with($normalizedUrl, '/')) {
                $normalizedUrl = '/' . $normalizedUrl;
            }
            
            $currentImages = [];
            if ($product->images) {
                if (is_array($product->images)) {
                    $currentImages = $product->images;
                } else {
                    $decoded = json_decode($product->images, true);
                    $currentImages = $decoded ?: [];
                }
            }
            
            $currentOriginalImages = [];
            if ($product->original_images) {
                if (is_array($product->original_images)) {
                    $currentOriginalImages = $product->original_images;
                } else {
                    $decoded = json_decode($product->original_images, true);
                    $currentOriginalImages = $decoded ?: [];
                }
            }
            
            $filePath = public_path(ltrim($normalizedUrl, '/'));
            if (file_exists($filePath)) {
                @unlink($filePath);
                \Log::info('🗑️ Gallery file deleted:', ['path' => $filePath]);
            }
            
            $filename = basename($normalizedUrl);
            $originalPath = public_path('images/uploads/originals/' . $filename);
            if (file_exists($originalPath)) {
                @unlink($originalPath);
                \Log::info('🗑️ Original gallery file deleted:', ['path' => $originalPath]);
            }
            
            \Log::info('🔍 Before deletion', [
                'product_id' => $id,
                'deleting_url' => $normalizedUrl,
                'total_before' => count($currentImages),
                'all_images' => $currentImages
            ]);

            $newImages = [];
            $newOriginalImages = [];
            
            foreach ($currentImages as $index => $img) {
                $normalizedImg = str_replace('\\', '/', $img);
                $normalizedImg = preg_replace('#https?://[^/]+#', '', $normalizedImg);
                $normalizedImg = preg_replace('#/+#', '/', $normalizedImg);
                if (!str_starts_with($normalizedImg, '/')) {
                    $normalizedImg = '/' . $normalizedImg;
                }
                
                if ($normalizedImg !== $normalizedUrl) {
                    $newImages[] = $img;
                    $newOriginalImages[] = $currentOriginalImages[$index] ?? null;
                }
            }
            
            // Не используем json_encode! Модель имеет cast 'array' и сама кодирует
            $product->images = $newImages;
            $product->original_images = $newOriginalImages;
            $product->save();
            
            \Log::info('✅ After deletion', [
                'product_id' => $id,
                'deleted_url' => $normalizedUrl,
                'total_after' => count($newImages),
                'remaining_images' => $newImages
            ]);
            
            return response()->json([
                'success' => true,
                'deleted' => $normalizedUrl,
                'remaining' => $newImages,
                'total' => count($newImages)
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Gallery image auto-delete failed', [
                'error' => $e->getMessage(),
                'product_id' => $id
            ]);
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function reorderImages($id, Request $request)
    {
        try {
            $product = OldProduct::findOrFail($id);
            
            $newOrder = $request->input('images');
            $newOriginalOrder = $request->input('original_images');
            
            if (!is_array($newOrder)) {
                return response()->json(['success' => false, 'error' => 'Invalid images array'], 400);
            }
            
            \Log::info('🔄 REORDER GALLERY IMAGES', [
                'product_id' => $id,
                'images_count' => count($newOrder)
            ]);
            
            // Нормализуем пути
            $normalizedImages = array_map(function($img) {
                $normalized = str_replace('\\', '/', $img);
                $normalized = preg_replace('#https?://[^/]+#', '', $normalized);
                $normalized = preg_replace('#/+#', '/', $normalized);
                if (!str_starts_with($normalized, '/')) {
                    $normalized = '/' . $normalized;
                }
                return $normalized;
            }, $newOrder);
            
            $normalizedOriginals = [];
            if (is_array($newOriginalOrder)) {
                $normalizedOriginals = array_map(function($img) {
                    if (!$img) return null;
                    $normalized = str_replace('\\', '/', $img);
                    $normalized = preg_replace('#https?://[^/]+#', '', $normalized);
                    $normalized = preg_replace('#/+#', '/', $normalized);
                    if (!str_starts_with($normalized, '/')) {
                        $normalized = '/' . $normalized;
                    }
                    return $normalized;
                }, $newOriginalOrder);
            }
            
            // Не используем json_encode! Модель имеет cast 'array'
            $product->images = array_values($normalizedImages);
            if (!empty($normalizedOriginals)) {
                $product->original_images = array_values($normalizedOriginals);
            }
            $product->save();
            
            \Log::info('✅ GALLERY IMAGES REORDERED', [
                'product_id' => $id,
                'new_order' => $normalizedImages
            ]);
            
            return response()->json([
                'success' => true,
                'images' => $normalizedImages,
                'original_images' => $normalizedOriginals,
                'message' => 'Порядок изображений сохранен'
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Reorder images failed', [
                'error' => $e->getMessage(),
                'product_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function setMainImage($id, Request $request)
    {
        try {
            $product = OldProduct::findOrFail($id);
            
            $newMainImageUrl = $request->input('url');
            $originalImageUrl = $request->input('original_url');
            $isAutoSave = $request->input('auto_save', false);
            
            if (!$newMainImageUrl) {
                return response()->json(['success' => false, 'error' => 'No image URL provided'], 400);
            }
            
            // Нормализация нового главного изображения
            $normalizedNewMain = str_replace('\\', '/', $newMainImageUrl);
            $normalizedNewMain = preg_replace('#https?://[^/]+#', '', $normalizedNewMain);
            $normalizedNewMain = preg_replace('#/+#', '/', $normalizedNewMain);
            if (!str_starts_with($normalizedNewMain, '/')) {
                $normalizedNewMain = '/' . $normalizedNewMain;
            }
            
            // Нормализация оригинала
            $normalizedOriginal = null;
            if ($originalImageUrl) {
                $normalizedOriginal = str_replace('\\', '/', $originalImageUrl);
                $normalizedOriginal = preg_replace('#https?://[^/]+#', '', $normalizedOriginal);
                $normalizedOriginal = preg_replace('#/+#', '/', $normalizedOriginal);
                if (!str_starts_with($normalizedOriginal, '/')) {
                    $normalizedOriginal = '/' . $normalizedOriginal;
                }
            }
            
            \Log::info('🔄 SET AS MAIN IMAGE', [
                'product_id' => $id,
                'new_main' => $normalizedNewMain,
                'original' => $normalizedOriginal,
                'old_avatar' => $product->avatar,
                'is_auto_save' => $isAutoSave
            ]);
            
            // Получаем текущие изображения галереи
            $currentImages = [];
            if ($product->images) {
                if (is_array($product->images)) {
                    $currentImages = $product->images;
                } else {
                    $decoded = json_decode($product->images, true);
                    $currentImages = $decoded ?: [];
                }
            }
            
            // Получаем текущие оригиналы галереи
            $currentOriginalImages = [];
            if ($product->original_images) {
                if (is_array($product->original_images)) {
                    $currentOriginalImages = $product->original_images;
                } else {
                    $decoded = json_decode($product->original_images, true);
                    $currentOriginalImages = $decoded ?: [];
                }
            }
            
            // Находим индекс нового главного изображения в галерее (если оно оттуда)
            $newMainIndex = null;
            $newMainOriginal = $normalizedOriginal;
            
            foreach ($currentImages as $index => $img) {
                $normalizedImg = str_replace('\\', '/', $img);
                $normalizedImg = preg_replace('#https?://[^/]+#', '', $normalizedImg);
                $normalizedImg = preg_replace('#/+#', '/', $normalizedImg);
                if (!str_starts_with($normalizedImg, '/')) {
                    $normalizedImg = '/' . $normalizedImg;
                }
                
                if ($normalizedImg === $normalizedNewMain) {
                    $newMainIndex = $index;
                    // Если нашли в галерее, берем оригинал оттуда
                    if (!$newMainOriginal) {
                        $newMainOriginal = $currentOriginalImages[$index] ?? null;
                    }
                    break;
                }
            }
            
            // Удаляем новое главное из галереи (если оно было там)
            if ($newMainIndex !== null) {
                array_splice($currentImages, $newMainIndex, 1);
                array_splice($currentOriginalImages, $newMainIndex, 1);
                \Log::info('✅ Removed new main from gallery', ['index' => $newMainIndex]);
            }
            
            // Сохраняем старое главное
            $oldAvatar = $product->avatar;
            $oldOriginalAvatar = $product->original_avatar;
            
            // Если было старое главное изображение И это не автосохранение нового фото, добавляем старое в галерею
            if ($oldAvatar && $oldAvatar !== '' && !$isAutoSave) {
                $normalizedOldAvatar = str_replace('\\', '/', $oldAvatar);
                $normalizedOldAvatar = preg_replace('#https?://[^/]+#', '', $normalizedOldAvatar);
                $normalizedOldAvatar = preg_replace('#/+#', '/', $normalizedOldAvatar);
                if (!str_starts_with($normalizedOldAvatar, '/')) {
                    $normalizedOldAvatar = '/' . $normalizedOldAvatar;
                }
                
                $currentImages[] = $normalizedOldAvatar;
                $currentOriginalImages[] = $oldOriginalAvatar;
                
                \Log::info('✅ Added old avatar to gallery', ['old_avatar' => $normalizedOldAvatar]);
            }
            
            // Обновляем продукт (не используем json_encode - модель имеет cast 'array')
            $product->avatar = $normalizedNewMain;
            $product->original_avatar = $newMainOriginal;
            $product->images = array_values($currentImages);
            $product->original_images = array_values($currentOriginalImages);
            $product->save();
            
            \Log::info('✅ MAIN IMAGE UPDATED', [
                'product_id' => $id,
                'new_avatar' => $product->avatar,
                'new_original_avatar' => $product->original_avatar,
                'gallery_count' => count($currentImages)
            ]);
            
            // Формируем полные URL для ответа
            $baseUrl = rtrim(config('app.uploads_base_url', config('app.url')), '/');
            
            $newAvatarUrl = $product->avatar;
            if (!str_starts_with($newAvatarUrl, 'http')) {
                $newAvatarUrl = $baseUrl . $product->avatar;
            }
            
            $galleryImages = array_map(function($img) use ($baseUrl) {
                if (str_starts_with($img, 'http')) {
                    return $img;
                }
                return $baseUrl . $img;
            }, $currentImages);
            
            return response()->json([
                'success' => true,
                'avatar' => $product->avatar,
                'avatar_url' => $newAvatarUrl,
                'original_avatar' => $product->original_avatar,
                'images' => $currentImages,
                'images_urls' => $galleryImages,
                'original_images' => $currentOriginalImages,
                'message' => $isAutoSave ? 'Главное изображение загружено и сохранено' : 'Главное изображение успешно установлено'
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Set main image failed', [
                'error' => $e->getMessage(),
                'product_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

