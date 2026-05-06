<?php

namespace App\Filament\Resources\OldProductResource\Pages;

use App\Filament\Resources\OldProductResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use App\Services\WatermarkService;
use Illuminate\Support\Facades\Storage;
use App\Models\ProductCategoryPriority;

class CreateOldProduct extends CreateRecord
{
    protected static string $resource = OldProductResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        \Log::info('=== НАЧАЛО mutateFormDataBeforeCreate ===');
        \Log::info('Incoming data keys:', ['keys' => array_keys($data)]);
        \Log::info('avatar_upload:', ['avatar_upload' => $data['avatar_upload'] ?? 'НЕ УСТАНОВЛЕНО']);
        \Log::info('gallery_upload:', ['gallery_upload' => $data['gallery_upload'] ?? 'НЕ УСТАНОВЛЕНО']);
        
        // Логируем конфигурацию Livewire
        \Log::info('Livewire config:', [
            'disk' => config('livewire.temporary_file_upload.disk'),
            'directory' => config('livewire.temporary_file_upload.directory')
        ]);
        
        $watermarkService = app(WatermarkService::class);

        // CroppableFileUpload возвращает массив — извлекаем строку
        if (isset($data['avatar_upload']) && is_array($data['avatar_upload'])) {
            $data['avatar_upload'] = !empty($data['avatar_upload']) ? reset($data['avatar_upload']) : null;
        }

        if (isset($data['avatar_upload']) && $data['avatar_upload']) {
            $tempPath = $data['avatar_upload'];
            \Log::info('Avatar: Processing', ['type' => gettype($tempPath), 'value' => $tempPath]);
            
            if (is_string($tempPath)) {
                if (str_starts_with($tempPath, 'images/uploads/')) {
                    \Log::info('Avatar: Already processed by cropper');
                    $data['avatar'] = '/' . $tempPath;
                    $filename = basename($tempPath);
                    $originalPath = 'images/uploads/originals/' . $filename;
                    if (file_exists(public_path($originalPath))) {
                        $data['original_avatar'] = '/' . $originalPath;
                    }
                    if (isset($data['avatar_sizes']) && is_string($data['avatar_sizes'])) {
                        $decoded = json_decode($data['avatar_sizes'], true);
                        $data['avatar_sizes'] = is_array($decoded) ? $decoded : null;
                    }
                } else {
                    $disksToTry = ['public', 'local'];
                    $found = false;
                    
                    foreach ($disksToTry as $diskName) {
                        $disk = \Storage::disk($diskName);
                        
                        $pathsToTry = [
                            'livewire-tmp/' . $tempPath,
                            $tempPath
                        ];
                        
                        foreach ($pathsToTry as $path) {
                            $fullPath = $disk->path($path);
                            $exists = $disk->exists($path);
                            
                            \Log::info("Avatar: Checking disk '$diskName' with path", [
                                'path' => $path,
                                'full_path' => $fullPath,
                                'exists' => $exists,
                                'is_file' => file_exists($fullPath)
                            ]);
                        
                            if ($exists) {
                                $found = true;
                                \Log::info("Avatar: FOUND on disk '$diskName' at path '$path'!");
                                
                                $filename = uniqid() . '.png';
                                $finalPath = public_path('images/uploads/' . $filename);
                                
                                $tempFullPath = $disk->path($path);
                                \Log::info('Avatar: Copying', [
                                    'from' => $tempFullPath,
                                    'to' => $finalPath,
                                    'source_exists' => file_exists($tempFullPath)
                                ]);
                                
                                // Сохраняем оригинал ДО наложения ватермарка
                                $originalPath = public_path('images/uploads/originals/' . $filename);
                                if (!is_dir(dirname($originalPath))) {
                                    mkdir(dirname($originalPath), 0755, true);
                                }
                                copy($tempFullPath, $originalPath);
                                copy($tempFullPath, $finalPath);
                                
                                \Log::info('Avatar: Applying watermark', ['path' => $finalPath]);
                                $watermarkService->applyWatermark($finalPath);
                                
                                $data['avatar'] = '/images/uploads/' . $filename;
                                $data['original_avatar'] = '/images/uploads/originals/' . $filename;
                                \Log::info('Avatar: SUCCESS!', ['avatar' => $data['avatar']]);
                                break 2;
                            }
                        }
                        
                        if ($found) break;
                    }
                    
                    if (!$found) {
                        \Log::error('Avatar: NOT FOUND on any disk!');
                        
                        $searchPaths = [
                            storage_path('app/public/livewire-tmp/' . $tempPath),
                            storage_path('app/private/livewire-tmp/' . $tempPath),
                            storage_path('app/livewire-tmp/' . $tempPath),
                            storage_path('app/public/' . $tempPath),
                            storage_path('app/private/' . $tempPath),
                            storage_path('app/' . $tempPath),
                        ];
                        
                        foreach ($searchPaths as $searchPath) {
                            \Log::info('Avatar: Manual search', [
                                'path' => $searchPath,
                                'exists' => file_exists($searchPath)
                            ]);
                        }
                    }
                }
            }
            unset($data['avatar_upload']);
        }

        if (isset($data['gallery_upload']) && is_array($data['gallery_upload']) && count($data['gallery_upload']) > 0) {
            $newImages = [];
            $newOriginalImages = [];
            \Log::info('Gallery: Processing', ['count' => count($data['gallery_upload'])]);
            
            foreach ($data['gallery_upload'] as $index => $tempPath) {
                \Log::info("Gallery[$index]: Processing", ['type' => gettype($tempPath), 'value' => $tempPath]);
                
                if (str_starts_with($tempPath, 'images/uploads/')) {
                    \Log::info("Gallery[$index]: Already processed by cropper");
                    $newImages[] = '/' . $tempPath;
                    
                    $filename = basename($tempPath);
                    $originalPath = 'images/uploads/originals/' . $filename;
                    if (file_exists(public_path($originalPath))) {
                        $newOriginalImages[] = '/' . $originalPath;
                        \Log::info("Gallery[$index]: Original found", ['path' => $originalPath]);
                    } else {
                        $newOriginalImages[] = null;
                    }
                    continue;
                }
                
                $disksToTry = ['public', 'local'];
                $found = false;
                
                foreach ($disksToTry as $diskName) {
                    $disk = \Storage::disk($diskName);
                    
                    $pathsToTry = [
                        'livewire-tmp/' . $tempPath,
                        $tempPath
                    ];
                    
                    foreach ($pathsToTry as $path) {
                        $fullPath = $disk->path($path);
                        $exists = $disk->exists($path);
                        
                        \Log::info("Gallery[$index]: Checking disk '$diskName' with path", [
                            'path' => $path,
                            'full_path' => $fullPath,
                            'exists' => $exists,
                            'is_file' => file_exists($fullPath)
                        ]);
                        
                        if ($exists) {
                            $found = true;
                            \Log::info("Gallery[$index]: FOUND on disk '$diskName' at path '$path'!");
                            
                            $filename = uniqid() . '.png';
                            $finalPath = public_path('images/uploads/' . $filename);
                            $originalFinalPath = public_path('images/uploads/originals/' . $filename);
                            
                            if (!file_exists(public_path('images/uploads'))) {
                                mkdir(public_path('images/uploads'), 0755, true);
                            }
                            if (!file_exists(public_path('images/uploads/originals'))) {
                                mkdir(public_path('images/uploads/originals'), 0755, true);
                            }
                            
                            $tempFullPath = $disk->path($path);
                            copy($tempFullPath, $finalPath);
                            copy($tempFullPath, $originalFinalPath);
                            
                            $watermarkService->applyWatermark($finalPath);
                            
                            $newImages[] = '/images/uploads/' . $filename;
                            $newOriginalImages[] = '/images/uploads/originals/' . $filename;
                            \Log::info("Gallery[$index]: SUCCESS!", [
                                'image' => '/images/uploads/' . $filename,
                                'original' => '/images/uploads/originals/' . $filename
                            ]);
                            break 2;
                        }
                    }
                    
                    if ($found) break;
                }
                
                if (!$found) {
                    \Log::error("Gallery[$index]: NOT FOUND on any disk!");
                }
            }

            $data['images'] = json_encode($newImages);
            $data['original_images'] = json_encode($newOriginalImages);
            \Log::info('Gallery: Final originals', ['count' => count($newOriginalImages), 'originals' => $newOriginalImages]);
            unset($data['gallery_upload']);
        } else {
            if (empty($data['images'])) {
                $data['images'] = '[]';
            }
            if (empty($data['original_images'])) {
                $data['original_images'] = '[]';
            }
        }

        // Генерируем slug если он пустой
        if (empty($data['slug']) && !empty($data['name'])) {
            $data['slug'] = \Str::slug($data['name']);
        }
        
        // Обрабатываем поле online для новых товаров
        if (!array_key_exists('online', $data)) {
            // Поле не передано - устанавливаем по умолчанию
            $availability = $data['availability'] ?? 7;
            if ($availability != 9 && $availability != 5) {
                $data['online'] = 1;
            } else {
                $data['online'] = 0;
            }
        } else {
            // Поле передано - используем значение из формы
            $data['online'] = $data['online'] ? 1 : 0;
        }
        
        // ОБРАБОТКА ПОЛЕЙ БРОНИ при смене статуса
        $availability = (int) ($data['availability'] ?? 7);
        if ($availability === 9) {
            $data['booked_at'] = now()->startOfDay();
            // ГАРАНТИРУЕМ наличие booked_expire — всегда
            if (empty($data['booked_expire'])) {
                $data['booked_expire'] = now()->addDays(4)->startOfDay();
            }
            \Log::info('[BOOKING:CREATE] Создан товар со статусом Забронировано', [
                'booked_at' => $data['booked_at'],
                'booked_expire' => $data['booked_expire'],
                'booked_by' => $data['booked_by'] ?? null,
            ]);
        } else {
            // Если статус НЕ "Забронировано", очищаем все поля брони
            $data['booked_by'] = null;
            $data['booked_at'] = null;
            $data['booked_expire'] = null;
        }
        
        \Log::info('=== КОНЕЦ mutateFormDataBeforeCreate ===');
        \Log::info('Final avatar:', ['avatar' => $data['avatar'] ?? 'NULL']);
        \Log::info('Final images:', ['images' => $data['images'] ?? 'NULL']);
        \Log::info('Final slug:', ['slug' => $data['slug'] ?? 'NULL']);

        return $data;
    }

    protected function afterCreate(): void
    {
        // Сохраняем приоритет для каждой категории товара
        $product = $this->record->fresh(['categories']);
        $priority = $product->priority ?? $product->id;
        $availability = $product->availability ?? 7;
        $categories = $product->categories;

        // Если приоритет не установлен или равен 0, используем ID
        if ($priority == 0) {
            $priority = $product->id;
            $product->priority = $priority;
            $product->save();
        }

        // Обновляем приоритет для всех категорий товара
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
