<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

class Review extends Model
{
    protected $table = 'blog';
    
    protected $connection = 'production';
    
    protected $fillable = [
        'name',
        'slug',
        'text',
        'image',
        'tags',
        'type',
        'status',
        'order',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    protected static function booted()
    {
        static::addGlobalScope('feedback', function ($query) {
            $query->where('type', 'feedback');
        });
    }

    protected $appends = [
        'image_url',
        'status_label'
    ];

    public function getImageUrlAttribute()
    {
        if (!$this->image) {
            return asset('images/content/antique_1.png');
        }

        $isLegacyDate = false;
        if ($this->created_at) {
            try {
                $isLegacyDate = \Carbon\Carbon::parse($this->created_at)->lt(\Carbon\Carbon::parse('2018-07-19'));
            } catch (\Throwable $e) {
                $isLegacyDate = false;
            }
        }

        // Если уже полный URL - нормализуем и проверяем наличие локального файла; при отсутствии — фолбек в /img/
        if (str_starts_with($this->image, 'http')) {
            $url = $this->image;
            $path = ltrim(parse_url($url, PHP_URL_PATH) ?: '', '/');

            if ($path) {
                if (File::exists(public_path($path))) {
                    return $url;
                }
                if (str_contains($path, 'images/content/img/')) {
                    $prodPath = str_replace('images/content/img/', 'img/', $path);
                    return url($prodPath);
                }
                if ($isLegacyDate && str_contains($path, 'images/content/')) {
                    $prodPath = str_replace('images/content/img/', 'img/', $path);
                    $prodPath = str_replace('images/content/uploads/', 'images/uploads/', $prodPath);
                    return url($prodPath);
                }
            }

            // Нормализация content/uploads → uploads
            if (str_contains($url, '/images/content/uploads/')) {
                $url = str_replace('/images/content/uploads/', '/images/uploads/', $url);
            }
            // Нормализация content/img → img
            if (str_contains($url, '/images/content/img/')) {
                $url = str_replace('/images/content/img/', '/img/', $url);
            }
            return $url;
        }

        $imagePath = $this->image;
        $imagePath = str_replace('\\', '/', $imagePath);
        $imagePath = ltrim($imagePath, '/');

        // Если путь уже начинается с img/ — отдаём как есть
        if (str_starts_with($imagePath, 'img/')) {
            return $this->resolveImageUrl($imagePath);
        }
        
        // Старые изображения: images/content/uploads/xxx.jpg → woodstream.online/images/uploads/xxx.jpg
        if (str_starts_with($imagePath, 'images/content/uploads/')) {
            $normalized = str_replace('images/content/uploads/', 'images/uploads/', $imagePath);
            return $this->resolveUploadsUrl($normalized);
        }
        
        // Новые и старые изображения в images/uploads/
        if (str_starts_with($imagePath, 'images/uploads/')) {
            return $this->resolveUploadsUrl($imagePath);
        }
        
        // Путь вида images/content/img/... → сначала проверяем оригинал, затем фолбек в /img/
        if (str_starts_with($imagePath, 'images/content/img/')) {
            if (File::exists(public_path($imagePath))) {
                return $this->resolveImageUrl($imagePath);
            }
            $prodImgPath = str_replace('images/content/img/', 'img/', $imagePath);
            return $this->resolveImageUrl($prodImgPath);
        }

        // Общий случай: images/content/... → проверяем, иначе пробуем упрощения и /img/
        if (str_starts_with($imagePath, 'images/content/')) {
            if (File::exists(public_path($imagePath))) {
                return $this->resolveImageUrl($imagePath);
            }
            $legacyPath = str_replace('images/content/', 'images/', $imagePath);
            if (File::exists(public_path($legacyPath))) {
                return $this->resolveImageUrl($legacyPath);
            }
            // Фолбек для очень старых отзывов в /img/
            if ($isLegacyDate) {
                $prodImgPath = str_replace('images/content/img/', 'img/', $imagePath);
                return $this->resolveImageUrl($prodImgPath);
            }
        }
        
        // Если в БД только имя файла — пытаемся найти по наиболее вероятным каталогам
        if (!str_contains($imagePath, '/')) {
            $try = [
                'img/' . $imagePath,
                'images/uploads/' . $imagePath,
                'images/content/reviews/' . $imagePath,
            ];
            foreach ($try as $candidate) {
                if (File::exists(public_path($candidate))) {
                    return $this->resolveImageUrl($candidate);
                }
            }
        }
        
        // Финальный фолбек: не модифицируем исходный путь, но приводим к абсолютному URL
        return $this->resolveImageUrl($imagePath);
    }

    protected function resolveUploadsUrl(string $path): string
    {
        $normalized = str_replace('\\', '/', ltrim($path, '/'));
        $primaryBase = rtrim(config('app.uploads_base_url', config('app.url')), '/');
        $fallbackBase = rtrim(config('app.uploads_fallback_base_url', 'https://woodstream.online'), '/');

        // Старые изображения в uploads всегда на woodstream.online
        $base = File::exists(public_path($normalized)) ? $primaryBase : $fallbackBase;

        return $base . '/' . $normalized;
    }
    
    protected function resolveImageUrl(string $path): string
    {
        $normalized = str_replace('\\', '/', ltrim($path, '/'));
        $primaryBase = rtrim(config('app.uploads_base_url', config('app.url')), '/');
        $fallbackBase = rtrim(config('app.uploads_fallback_base_url', 'https://woodstream.online'), '/');

        $base = File::exists(public_path($normalized)) ? $primaryBase : $fallbackBase;

        return $base . '/' . $normalized;
    }

    public function getStatusLabelAttribute()
    {
        if ($this->status) {
            return 'Опубликован';
        }
        return 'На модерации';
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function scopeModerated($query)
    {
        return $query->where('status', 1);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('order')->orderBy('created_at', 'desc');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 1);
    }
}
