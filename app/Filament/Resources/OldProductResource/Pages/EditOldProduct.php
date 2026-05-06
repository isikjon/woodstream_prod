<?php

namespace App\Filament\Resources\OldProductResource\Pages;

use App\Filament\Resources\OldProductResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;
use App\Services\WatermarkService;
use App\Models\ProductCategoryPriority;

class EditOldProduct extends EditRecord
{
    protected static string $resource = OldProductResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $product = $this->record;
        $availability = $product->availability ?? 7;
        
        $category = $product->categories->first();
        if ($category) {
            $categoryPriority = ProductCategoryPriority::where('id_product', $product->id)
                ->where('id_category', $category->id)
                ->where('availability', $availability)
                ->first();
            
            if ($categoryPriority && $categoryPriority->priority) {
                $data['priority'] = $categoryPriority->priority;
            }
        }
        
        if (empty($data['priority']) || $data['priority'] == 0) {
            $generalPriority = ProductCategoryPriority::where('id_product', $product->id)
                ->whereNull('id_category')
                ->where('availability', $availability)
                ->first();
            
            if ($generalPriority && $generalPriority->priority) {
                $data['priority'] = $generalPriority->priority;
            }
        }
        
        if (empty($data['slug']) && !empty($data['name'])) {
            $data['slug'] = \Str::slug($data['name']);
        }
        
        $data['gallery_upload'] = [];
        $data['avatar_upload'] = [];
        
        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Actions\ForceDeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['gallery_upload']) && !is_array($data['gallery_upload'])) {
            $data['gallery_upload'] = [];
        }
        
        // CroppableFileUpload возвращает массив — извлекаем строку
        if (isset($data['avatar_upload']) && is_array($data['avatar_upload'])) {
            $data['avatar_upload'] = !empty($data['avatar_upload']) ? reset($data['avatar_upload']) : null;
        }
        if (isset($data['avatar_upload']) && !is_string($data['avatar_upload']) && !is_null($data['avatar_upload'])) {
            $data['avatar_upload'] = null;
        }
        
        if (isset($data['delete_avatar']) && $data['delete_avatar'] == '1') {
            if ($this->record->avatar) {
                $oldAvatarPath = public_path(ltrim($this->record->avatar, '/'));
                if (file_exists($oldAvatarPath)) {
                    @unlink($oldAvatarPath);
                }
            }
            if ($this->record->original_avatar) {
                $oldOriginalPath = public_path(ltrim($this->record->original_avatar, '/'));
                if (file_exists($oldOriginalPath)) {
                    @unlink($oldOriginalPath);
                }
            }
            $sizes = is_array($this->record->avatar_sizes) ? $this->record->avatar_sizes : json_decode($this->record->avatar_sizes ?? '{}', true);
            if (is_array($sizes)) {
                foreach ($sizes as $path) {
                    $fullPath = public_path(ltrim($path, '/'));
                    if (file_exists($fullPath)) {
                        @unlink($fullPath);
                    }
                }
            }
            $data['avatar'] = null;
            $data['original_avatar'] = null;
            $data['avatar_sizes'] = null;
        }

        if (isset($data['avatar_sizes']) && is_string($data['avatar_sizes'])) {
            $decoded = json_decode($data['avatar_sizes'], true);
            $data['avatar_sizes'] = is_array($decoded) ? $decoded : null;
        }
        
        if (isset($data['avatar_upload']) && $data['avatar_upload']) {
            $tempPath = $data['avatar_upload'];
            if (is_string($tempPath)) {
                if (str_starts_with($tempPath, 'images/uploads/')) {
                    $data['avatar'] = '/' . $tempPath;
                    
                    $filename = basename($tempPath);
                    $originalPath = 'images/uploads/originals/' . $filename;
                    if (file_exists(public_path($originalPath))) {
                        $data['original_avatar'] = '/' . $originalPath;
                    }
                } else {
                    $disk = \Storage::disk('public');
                    
                    if ($disk->exists($tempPath)) {
                        $filename = uniqid() . '.png';
                        $finalPath = public_path('images/uploads/' . $filename);
                        $originalPath = public_path('images/uploads/originals/' . $filename);
                        
                        $tempFullPath = $disk->path($tempPath);
                        
                        // Сохраняем оригинал ДО наложения ватермарка
                        if (!is_dir(dirname($originalPath))) {
                            mkdir(dirname($originalPath), 0755, true);
                        }
                        copy($tempFullPath, $originalPath);
                        copy($tempFullPath, $finalPath);
                        
                        $watermarkService = app(WatermarkService::class);
                        $watermarkService->applyWatermark($finalPath);
                        
                        $data['avatar'] = '/images/uploads/' . $filename;
                        $data['original_avatar'] = '/images/uploads/originals/' . $filename;
                    }
                }
            }
        } else {
            if (!isset($data['avatar']) && $this->record->avatar) {
                $data['avatar'] = $this->record->avatar;
            }
            if (!isset($data['original_avatar']) && $this->record->original_avatar) {
                $data['original_avatar'] = $this->record->original_avatar;
            }
            if (!isset($data['avatar_sizes']) && $this->record->avatar_sizes) {
                $data['avatar_sizes'] = $this->record->avatar_sizes;
            }
        }

        unset($data['avatar_upload'], $data['delete_avatar']);

        $currentImages = [];
        if (!empty($data['images'])) {
            if (is_array($data['images'])) {
                $currentImages = $data['images'];
            } else {
                $decoded = json_decode($data['images'], true);
                $currentImages = $decoded ?: [];
            }
        } else {
            if (!empty($this->record->images)) {
                if (is_array($this->record->images)) {
                    $currentImages = $this->record->images;
                } else {
                    $decoded = json_decode($this->record->images, true);
                    $currentImages = $decoded ?: [];
                }
            }
        }
        
        $currentOriginalImages = [];
        if (!empty($this->record->original_images)) {
            if (is_array($this->record->original_images)) {
                $currentOriginalImages = $this->record->original_images;
            } else {
                $decoded = json_decode($this->record->original_images, true);
                $currentOriginalImages = $decoded ?: [];
            }
        }

        $currentImages = array_map(function($img) {
            $img = str_replace('\\', '/', $img);
            $img = preg_replace('#https?://[^/]+#', '', $img);
            $img = preg_replace('#/+#', '/', $img);
            if (!str_starts_with($img, '/')) {
                $img = '/' . $img;
            }
            return $img;
        }, $currentImages);

        if (isset($data['images_to_delete'])) {
            $toDelete = json_decode($data['images_to_delete'], true) ?: [];
            
            if (!empty($toDelete)) {
                $toDelete = array_map(function($url) {
                    $url = str_replace('\\', '/', $url);
                    $url = preg_replace('#https?://[^/]+#', '', $url);
                    $url = preg_replace('#/+#', '/', $url);
                    if (!str_starts_with($url, '/')) {
                        $url = '/' . $url;
                    }
                    return $url;
                }, $toDelete);
                
                foreach ($toDelete as $imageUrl) {
                    $filePath = public_path(ltrim($imageUrl, '/'));
                    if (file_exists($filePath)) {
                        @unlink($filePath);
                    }
                    
                    $filename = basename($imageUrl);
                    $originalPath = public_path('images/uploads/originals/' . $filename);
                    if (file_exists($originalPath)) {
                        @unlink($originalPath);
                    }
                }
                
                $indicesToKeep = [];
                foreach ($currentImages as $index => $img) {
                    if (!in_array($img, $toDelete)) {
                        $indicesToKeep[] = $index;
                    }
                }
                
                $currentImages = array_values(array_intersect_key($currentImages, array_flip($indicesToKeep)));
                $currentOriginalImages = array_values(array_intersect_key($currentOriginalImages, array_flip($indicesToKeep)));
            }
            unset($data['images_to_delete']);
        }

        if (isset($data['gallery_upload']) && is_array($data['gallery_upload']) && count($data['gallery_upload']) > 0) {
            $allAlreadyProcessed = true;
            foreach ($data['gallery_upload'] as $tempPath) {
                $normalizedPath = str_replace('\\', '/', $tempPath);
                $normalizedPath = preg_replace('#https?://[^/]+#', '', $normalizedPath);
                $normalizedPath = preg_replace('#/+#', '/', $normalizedPath);
                if (!str_starts_with($normalizedPath, '/')) {
                    $normalizedPath = '/' . $normalizedPath;
                }
                
                if (!str_starts_with($normalizedPath, '/images/uploads/')) {
                    $allAlreadyProcessed = false;
                    break;
                }
            }
            
            if ($allAlreadyProcessed) {
                $newImages = [];
                $newOriginalImages = [];
                
                foreach ($data['gallery_upload'] as $tempPath) {
                    $normalizedPath = str_replace('\\', '/', $tempPath);
                    $normalizedPath = preg_replace('#https?://[^/]+#', '', $normalizedPath);
                    $normalizedPath = preg_replace('#/+#', '/', $normalizedPath);
                    if (!str_starts_with($normalizedPath, '/')) {
                        $normalizedPath = '/' . $normalizedPath;
                    }
                    
                    $newImages[] = $normalizedPath;
                    
                    $filename = basename($normalizedPath);
                    $originalPath = 'images/uploads/originals/' . $filename;
                    if (file_exists(public_path($originalPath))) {
                        $newOriginalImages[] = '/' . $originalPath;
                    } else {
                        $newOriginalImages[] = null;
                    }
                }
                
                $currentImages = array_merge($currentImages, $newImages);
                $currentOriginalImages = array_merge($currentOriginalImages, $newOriginalImages);
            } else {
            $watermarkService = app(WatermarkService::class);
            $newImages = [];
            $newOriginalImages = [];
            
            $disksToTry = ['local', 'public'];
            
                foreach ($data['gallery_upload'] as $tempPath) {
                $normalizedTempPath = str_replace('\\', '/', $tempPath);
                $normalizedTempPath = preg_replace('#https?://[^/]+#', '', $normalizedTempPath);
                $normalizedTempPath = preg_replace('#/+#', '/', $normalizedTempPath);
                if (!str_starts_with($normalizedTempPath, '/')) {
                    $normalizedTempPath = '/' . $normalizedTempPath;
                }
                
                if (str_starts_with($normalizedTempPath, '/images/uploads/')) {
                    $alreadyInCurrent = false;
                    foreach ($currentImages as $currentImg) {
                        $normalizedCurrent = str_replace('\\', '/', $currentImg);
                        $normalizedCurrent = preg_replace('#https?://[^/]+#', '', $normalizedCurrent);
                        $normalizedCurrent = preg_replace('#/+#', '/', $normalizedCurrent);
                        if (!str_starts_with($normalizedCurrent, '/')) {
                            $normalizedCurrent = '/' . $normalizedCurrent;
                        }
                        
                        if ($normalizedCurrent === $normalizedTempPath) {
                            $alreadyInCurrent = true;
                            break;
                        }
                    }
                    
                        if (!$alreadyInCurrent) {
                    $newImages[] = $normalizedTempPath;
                    
                    $filename = basename($normalizedTempPath);
                    $originalPath = 'images/uploads/originals/' . $filename;
                    if (file_exists(public_path($originalPath))) {
                        $newOriginalImages[] = '/' . $originalPath;
                    } else {
                        $newOriginalImages[] = null;
                            }
                    }
                    continue;
                }
                
                    $processed = false;
                
                foreach ($disksToTry as $diskName) {
                    $disk = \Storage::disk($diskName);
                    
                    $pathsToTry = [
                        $tempPath,
                        'livewire-tmp/' . $tempPath,
                    ];
                    
                    foreach ($pathsToTry as $tryPath) {
                        if ($disk->exists($tryPath)) {
                            $filename = uniqid() . '.png';
                    $finalPath = public_path('images/uploads/' . $filename);
                            $originalFinalPath = public_path('images/uploads/originals/' . $filename);
                    
                            if (!file_exists(public_path('images/uploads'))) {
                                mkdir(public_path('images/uploads'), 0755, true);
                            }
                            if (!file_exists(public_path('images/uploads/originals'))) {
                                mkdir(public_path('images/uploads/originals'), 0755, true);
                            }
                            
                            $tempFullPath = $disk->path($tryPath);
                            
                    copy($tempFullPath, $finalPath);
                            copy($tempFullPath, $originalFinalPath);
                    
                    $watermarkService->applyWatermark($finalPath);
                    
                    $newImages[] = '/images/uploads/' . $filename;
                            $newOriginalImages[] = '/images/uploads/originals/' . $filename;
                            
                            $processed = true;
                            break 2;
                        }
                    }
                }
            }

            $currentImages = array_merge($currentImages, $newImages);
            $currentOriginalImages = array_merge($currentOriginalImages, $newOriginalImages);
            }
        }
        
        unset($data['gallery_upload']);

        if (empty($currentImages) && !empty($this->record->images)) {
            if (is_array($this->record->images)) {
                $currentImages = $this->record->images;
            } else {
                $decoded = json_decode($this->record->images, true);
                $currentImages = $decoded ?: [];
            }
            
            if (is_array($this->record->original_images)) {
                $currentOriginalImages = $this->record->original_images;
            } else {
                $decoded = json_decode($this->record->original_images, true);
                $currentOriginalImages = $decoded ?: [];
            }
        }

        $currentImages = array_unique($currentImages);
        $currentImages = array_values($currentImages);
        $currentOriginalImages = array_values($currentOriginalImages);

        $data['images'] = json_encode($currentImages);
        $data['original_images'] = json_encode($currentOriginalImages);
        
        if (empty($data['slug']) && !empty($data['name'])) {
            $data['slug'] = \Str::slug($data['name']);
            
            $exists = \App\Models\OldProduct::where('slug', $data['slug'])
                ->where('id', '!=', $this->record->id)
                ->exists();
            
            if ($exists) {
                $data['slug'] = $data['slug'] . '-' . $this->record->id;
            }
        }
        
        if (!array_key_exists('online', $data)) {
            $availability = $data['availability'] ?? $this->record->availability ?? 7;
            if ($availability != 9 && $availability != 5) {
                $data['online'] = 1;
            } else {
                $data['online'] = 0;
            }
        } else {
            $data['online'] = $data['online'] ? 1 : 0;
        }
        
        // ОБРАБОТКА ПОЛЕЙ БРОНИ при смене статуса
        $availability = (int) ($data['availability'] ?? $this->record->availability ?? 7);
        $previousAvailability = (int) ($this->record->availability ?? 7);
        $statusChangedToBooked = ($availability === 9 && $previousAvailability !== 9);

        if ($availability === 9) {
            // Если статус ТОЛЬКО ЧТО сменился на "Забронировано" — ставим booked_at = сейчас
            if ($statusChangedToBooked) {
                $data['booked_at'] = now()->startOfDay();
                \Log::info('[BOOKING:SET] Статус изменён на Забронировано', [
                    'product_id' => $this->record->id,
                    'previous_availability' => $previousAvailability,
                    'booked_at' => $data['booked_at'],
                ]);
            }
            // Если статус уже был "Забронировано" — НЕ трогаем booked_at (сохраняем оригинальную дату)

            // Гарантируем наличие booked_expire (ВСЕГДА)
            if (empty($data['booked_expire'])) {
                $baseDate = $statusChangedToBooked ? now() : ($this->record->booked_at ?? now());
                $data['booked_expire'] = \Carbon\Carbon::parse($baseDate)->addDays(4)->startOfDay();
                \Log::info('[BOOKING:FIX] Установлен booked_expire при редактировании', [
                    'product_id' => $this->record->id,
                    'booked_expire' => $data['booked_expire'],
                ]);
            }
        } else {
            // Если статус НЕ "Забронировано", очищаем все поля брони
            if ($previousAvailability === 9) {
                \Log::info('[BOOKING:REMOVE] Бронь снята через админку', [
                    'product_id' => $this->record->id,
                    'new_availability' => $availability,
                    'was_booked_at' => $this->record->booked_at,
                    'was_booked_by' => $this->record->booked_by,
                ]);
            }
            $data['booked_by'] = null;
            $data['booked_at'] = null;
            $data['booked_expire'] = null;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $product = $this->record->fresh(['categories']);
        $priority = $product->priority ?? $product->id;
        $availability = $product->availability ?? 7;
        $categories = $product->categories;

        if ($priority == 0) {
            $priority = $product->id;
            $product->priority = $priority;
            $product->save();
        }

        foreach ($categories as $category) {
            ProductCategoryPriority::updateOrCreate(
                [
                    'id_product' => $product->id,
                    'id_category' => $category->id,
                    'availability' => $availability,
                ],
                [
                    'priority' => $priority,
                ]
            );
        }

        ProductCategoryPriority::updateOrCreate(
            [
                'id_product' => $product->id,
                'id_category' => null,
                'availability' => $availability,
            ],
            [
                'priority' => $priority,
            ]
        );

    }
}
