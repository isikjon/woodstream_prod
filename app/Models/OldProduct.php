<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class OldProduct extends Model
{
    protected $connection = 'production';
    protected $table = 'products';

    /**
     * Флаг: пропускать проверку существования изображений через HTTP HEAD.
     * Включается в админ-панели для ускорения отображения списка товаров.
     */
    public static bool $skipRemoteImageCheck = false;

    protected static function booted(): void
    {
        // Синхронизация status ↔ online при каждом сохранении
        // Старая админка пишет status (0/1), новая — online (true/false)
        static::saving(function (OldProduct $product) {
            if ($product->isDirty('online') && !$product->isDirty('status')) {
                $product->status = $product->online ? 1 : 0;
            } elseif ($product->isDirty('status') && !$product->isDirty('online')) {
                $product->online = ((int) $product->status) === 1;
            } elseif (!$product->isDirty('online') && !$product->isDirty('status')) {
                // Ни одно не менялось — ничего не трогаем
            } else {
                // Оба изменились — online (новая админка) приоритетнее
                $product->status = $product->online ? 1 : 0;
            }

            $availability = (int) $product->availability;

            // Логируем ЛЮБОЕ изменение availability
            if ($product->isDirty('availability')) {
                $old = $product->getOriginal('availability');
                \Log::info('[PRODUCT:STATUS_CHANGE]', [
                    'product_id' => $product->id,
                    'old_availability' => $old,
                    'new_availability' => $availability,
                    'booked_at' => $product->booked_at,
                    'booked_expire' => $product->booked_expire,
                    'booked_by' => $product->booked_by,
                    'trace' => collect(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 8))
                        ->map(fn ($frame) => ($frame['class'] ?? '') . '::' . ($frame['function'] ?? '') . ':' . ($frame['line'] ?? ''))
                        ->implode(' → '),
                ]);
            }

            // Если ставится availability = 9, гарантируем booked_expire
            if ($availability === 9 && empty($product->booked_expire)) {
                $baseDate = $product->booked_at ?? now();
                $product->booked_expire = \Carbon\Carbon::parse($baseDate)->addDays(4)->startOfDay();
                \Log::warning('[PRODUCT:BOOKING_SAFEGUARD] Принудительно установлен booked_expire', [
                    'product_id' => $product->id,
                    'booked_expire' => $product->booked_expire,
                ]);
            }

            // Если availability != 9, чистим orphaned booking-поля
            if ($availability !== 9) {
                if ($product->booked_at || $product->booked_by || $product->booked_expire) {
                    \Log::info('[PRODUCT:BOOKING_CLEANUP] Очистка orphaned booking-полей', [
                        'product_id' => $product->id,
                        'availability' => $availability,
                        'booked_at' => $product->booked_at,
                        'booked_by' => $product->booked_by,
                    ]);
                    $product->booked_at = null;
                    $product->booked_by = null;
                    $product->booked_expire = null;
                }
            }
        });
    }

    protected $fillable = [
        'name', 'slug', 'model', 'description', 'size', 'material',
        'price', 'special', 'availability', 'status', 'online',
        'images', 'avatar', 'video', 'comment', 'city_id',
        'id_country', 'id_style', 'arrived_at', 'priority', 'manual_priority',
        'booked_at', 'booked_expire', 'availability_last', 'expired_days',
        'century', 'old_url', 'order', 'booked_by', 'has_old_images',
        'original_avatar', 'original_images', 'avatar_sizes',
        'views_total', 'views_6m', 'is_hit',
    ];

    protected $casts = [
        'images'         => 'array',
        'original_images' => 'array',
        'avatar_sizes'   => 'array',
        'arrived_at'     => 'datetime',
        'booked_at'      => 'datetime',
        'booked_expire'  => 'datetime',
        'views_total'    => 'integer',
        'views_6m'       => 'integer',
        'is_hit'         => 'boolean',
    ];

    // ─── Скоупы ────────────────────────────────────────────────────────────────

    /**
     * Товары-хиты: ручной флаг is_hit=true ИЛИ в топе по просмотрам за 6 мес.
     * Приоритет у ручного флага; остальные сортируются по views_6m DESC.
     */
    public function scopeHits($query, int $minViews = 1)
    {
        return $query
            ->where('online', 1)
            ->whereNotIn('availability', [5, 9])
            ->where(function ($q) use ($minViews) {
                $q->where('is_hit', true)
                  ->orWhere('views_6m', '>=', $minViews);
            })
            ->orderByRaw('CASE WHEN `is_hit` = 1 THEN 0 ELSE 1 END')
            ->orderBy('views_6m', 'desc')
            ->orderBy('views_total', 'desc');
    }

    // ─── Связи ─────────────────────────────────────────────────────────────────

    public function categories()
    {
        return $this->belongsToMany(OldCategory::class, 'product_relations', 'id_product', 'id_category');
    }

    public function city()
    {
        return $this->belongsTo(OldCity::class, 'city_id');
    }

    public function country()
    {
        return $this->belongsTo(OldCountry::class, 'id_country');
    }

    public function status()
    {
        return $this->belongsTo(OldStatus::class, 'availability');
    }

    public function styles()
    {
        return $this->belongsToMany(OldStyle::class, 'product_styles', 'product_id', 'style_id');
    }

    public function bookingManager()
    {
        return $this->belongsTo(BookingManager::class, 'booked_by');
    }

    public function manager()
    {
        return $this->belongsTo(Manager::class, 'booked_by');
    }

    public function materials()
    {
        return $this->belongsToMany(Material::class, 'product_materials', 'id_product', 'id_material');
    }

    public function categoryPriorities()
    {
        return $this->hasMany(ProductCategoryPriority::class, 'id_product');
    }

    public function getCategoryPriority($categoryId, $availability)
    {
        $priority = ProductCategoryPriority::where('id_product', $this->id)
            ->where('id_category', $categoryId)
            ->where('availability', $availability)
            ->first();

        return $priority ? $priority->priority : null;
    }

    public function getFormattedPriceAttribute()
    {
        return number_format($this->price, 0, '.', ' ');
    }

    public function getFormattedSpecialAttribute()
    {
        return $this->special ? number_format($this->special, 0, '.', ' ') : null;
    }

    public function isSold(): bool
    {
        return (int) $this->availability === 5;
    }

    public function getDisplayPriceAttribute(): string
    {
        if ($this->isSold()) {
            return 'Уточните';
        }

        $value = $this->special > 0 ? $this->special : $this->price;

        if (!$value) {
            return 'Уточните';
        }

        return number_format($value, 0, ',', ' ') . ' ₽';
    }

    public function getGalleryAttribute()
    {
        $images = is_array($this->images) ? $this->images : json_decode($this->images, true);
        if (is_array($images) && !empty($this->avatar)) {
            $images = array_filter($images, function($img) {
                return $img !== $this->avatar;
            });
        }

        $isPublic = !app()->has('image_context') || app('image_context') !== 'admin';
        $validImages = [];
        foreach ($images ?: [] as $img) {
            $resolved = $this->resolveImageUrl($img);
            if ($resolved && $this->imageExists($img)) {
                if ($isPublic && str_contains($resolved, 'images/uploads/originals/')) {
                    $resolved = str_replace('images/uploads/originals/', 'images/uploads/', $resolved);
                }
                $validImages[] = $resolved;
            }
        }

        return array_values($validImages);
    }

    protected function imageExists(?string $path): bool
    {
        if (!$path) {
            return false;
        }

        $path = str_replace('\\', '/', $path);

        if (str_starts_with($path, 'http')) {
            return true;
        }

        $relativePath = ltrim($path, '/');
        $fullLocalPath = public_path($relativePath);

        if (File::exists($fullLocalPath)) {
            return true;
        }

        // В админ-панели пропускаем медленные HTTP HEAD запросы
        // Это главная причина тормозов — каждый товар делал сетевой запрос
        if (static::$skipRemoteImageCheck) {
            return !empty($path);
        }

        $cacheKey = 'img_exists_' . md5($relativePath);

        return cache()->remember($cacheKey, now()->addHours(24), function () use ($relativePath) {
            $fallbackBase = rtrim(config('app.uploads_fallback_base_url', 'https://woodstream.online'), '/');
            $fallbackUrl = $fallbackBase . '/' . $relativePath;

            try {
                $context = stream_context_create([
                    'http' => [
                        'method' => 'HEAD',
                        'timeout' => 2,
                    ]
                ]);
                $headers = @get_headers($fallbackUrl, 1, $context);
                if ($headers && (strpos($headers[0], '200') !== false || strpos($headers[0], '301') !== false || strpos($headers[0], '302') !== false)) {
                    return true;
                }
            } catch (\Exception $e) {
            }

            return false;
        });
    }

    public function getMainImageAttribute()
    {
        $context = app()->has('image_context') ? app('image_context') : 'product';
        return $this->getMainImageForContext($context);
    }

    public function getMainImageForContext(string $context = 'product'): string
    {
        $isPublic = !in_array($context, ['admin'], true);

        // В каталоге и на главной показываем ту же картинку, что на странице товара (с водяным знаком),
        // чтобы не зависеть от наличия водяного знака на размерах _catalog / _home.
        if ($isPublic && in_array($context, ['catalog', 'home'], true)) {
            $context = 'product';
        }

        $sizes = is_array($this->avatar_sizes) ? $this->avatar_sizes : json_decode($this->avatar_sizes ?? '{}', true);
        $path = $sizes[$context] ?? null;

        if ($path && $this->imageExists($path)) {
            $url = $this->resolveImageUrl($path);
            if ($isPublic) {
                $url = $this->ensureWatermarkedUrl($url, $path);
            }
            return $url;
        }

        $avatar = $this->avatar;

        // В админке показываем оригиналы без ватермарка
        if ($context === 'admin' && $avatar && !str_starts_with($avatar, 'http')) {
            $originalAvatar = $this->original_avatar;
            if ($originalAvatar && $this->imageExists($originalAvatar)) {
                return $this->resolveImageUrl($originalAvatar);
            }
            $originalPath = $this->deriveOriginalPath($avatar);
            if ($originalPath && $this->imageExists($originalPath)) {
                return $this->resolveImageUrl($originalPath);
            }
        }

        if ($avatar && $this->imageExists($avatar)) {
            $resolved = !str_starts_with($avatar, 'http')
                ? $this->resolveImageUrl($avatar)
                : $avatar;
            if ($isPublic) {
                $resolved = $this->ensureWatermarkedUrl($resolved, $avatar);
            }
            return $resolved;
        }

        $images = is_array($this->images) ? $this->images : json_decode($this->images, true);
        if ($images && count($images) > 0) {
            foreach ($images as $img) {
                if ($context === 'admin' && $img && !str_starts_with($img, 'http')) {
                    $origImg = $this->deriveOriginalPath($img);
                    if ($origImg && $this->imageExists($origImg)) {
                        return $this->resolveImageUrl($origImg);
                    }
                }
                if ($this->imageExists($img)) {
                    $resolved = !str_starts_with($img, 'http') ? $this->resolveImageUrl($img) : $img;
                    if ($isPublic) {
                        $resolved = $this->ensureWatermarkedUrl($resolved, $img);
                    }
                    return $resolved;
                }
            }
        }

        return 'https://via.placeholder.com/300x300/cccccc/666666?text=No+Image';
    }

    /**
     * На публике (главная, каталог, карточка товара) всегда отдавать URL ватермарк-версии.
     * Если путь или URL ведёт на originals/ — подменить на images/uploads/.
     */
    protected function ensureWatermarkedUrl(string $resolvedUrl, ?string $path): string
    {
        $path = $path ? str_replace('\\', '/', ltrim($path, '/')) : '';
        $check = $path ?: $resolvedUrl;
        if (!str_contains($check, 'images/uploads/originals/')) {
            return $resolvedUrl;
        }
        return str_replace('images/uploads/originals/', 'images/uploads/', $resolvedUrl);
    }

    /**
     * Вычислить путь к оригиналу из пути ватермарк-версии
     * images/uploads/file.jpg → images/uploads/originals/file.jpg
     */
    protected function deriveOriginalPath(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        $path = str_replace('\\', '/', ltrim($path, '/'));
        // Если уже оригинал — вернуть как есть
        if (str_contains($path, 'images/uploads/originals/')) {
            return $path;
        }
        if (str_contains($path, 'images/uploads/')) {
            return str_replace('images/uploads/', 'images/uploads/originals/', $path);
        }
        // Для других путей — подставить originals/ перед именем файла
        $filename = basename($path);
        return 'images/uploads/originals/' . $filename;
    }

    public function getPhotoUrlAttribute()
    {
        return $this->main_image;
    }

    protected function resolveImageUrl(?string $path): string
    {
        if (!$path) {
            return '';
        }

        $path = str_replace('\\', '/', $path);

        if (str_starts_with($path, 'http')) {
            return $path;
        }

        $relativePath = ltrim($path, '/');
        $primaryBase = rtrim(config('app.uploads_base_url', config('app.url')), '/');
        $fallbackBase = rtrim(config('app.uploads_fallback_base_url', 'https://woodstream.online'), '/');

        $fullLocalPath = public_path($relativePath);

        $base = File::exists($fullLocalPath) ? $primaryBase : $fallbackBase;

        return $base . '/' . $relativePath;
    }

    /**
     * Генерирует slug из названия товара
     */
    public function generateSlug()
    {
        if (empty($this->slug) && !empty($this->name)) {
            $this->slug = \Str::slug($this->name);

            // Если slug уже существует, добавляем ID
            $exists = static::where('slug', $this->slug)
                ->where('id', '!=', $this->id)
                ->exists();

            if ($exists) {
                $this->slug = $this->slug . '-' . $this->id;
            }
        }

        return $this->slug;
    }

    /**
     * Получить URL для товара
     */
    public function getUrlAttribute()
    {
        $slug = $this->slug ?: $this->generateSlug();
        return route('product.show', ['id' => $this->id, 'slug' => $slug]);
    }
}
