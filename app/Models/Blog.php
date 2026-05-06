<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

class Blog extends Model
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
        'telegram_message_id',
        'telegram_channel_id',
        'telegram_media_group_id',
        'vk_channel_post_id',
        'vk_wall_post_id',
        'posted_to_vk_channel_at',
        'posted_to_vk_wall_at',
        'video_path',
    ];

    protected $casts = [
        'status' => 'boolean',
        'posted_to_vk_channel_at' => 'datetime',
        'posted_to_vk_wall_at' => 'datetime',
    ];

    protected $attributes = [
        'tags' => '',
    ];

    protected $appends = [
        'image_url',
        'title',
        'excerpt',
    ];

    public function getIsFromTelegramAttribute(): bool
    {
        return !empty($this->telegram_message_id);
    }

    public function getIsPostedToVkChannelAttribute(): bool
    {
        return !empty($this->vk_channel_post_id);
    }

    public function getIsPostedToVkWallAttribute(): bool
    {
        return !empty($this->vk_wall_post_id);
    }

    public function getTelegramPostUrlAttribute(): ?string
    {
        if (!$this->telegram_channel_id || !$this->telegram_message_id) {
            return null;
        }
        $channelId = $this->telegram_channel_id;
        if (str_starts_with((string) $channelId, '-100')) {
            $channelId = substr((string) $channelId, 4);
        }
        return "https://t.me/c/{$channelId}/{$this->telegram_message_id}";
    }

    public function scopePublicBlog($query)
    {
        return $query
            ->where('status', 1)
            ->where('type', 'article')
            ->whereNull('telegram_message_id')
            ->where('name', 'not like', 'Фото от %')
            ->where('name', 'not like', 'Видео от %')
            ->where('name', 'not like', 'Запись от %');
    }

    /**
     * Есть ли сохранённое изображение статьи (не заглушка для списков).
     */
    public function hasFeaturedImage(): bool
    {
        $raw = $this->getAttributes()['image'] ?? null;

        return $raw !== null && trim((string) $raw) !== '';
    }

    public function getImageUrlAttribute()
    {
        if (!$this->hasFeaturedImage()) {
            return asset('images/content/blog-1.png');
        }

        if (str_starts_with($this->image, 'http')) {
            return $this->image;
        }

        $imagePath = $this->image;
        $imagePath = str_replace('\\', '/', $imagePath);
        $imagePath = ltrim($imagePath, '/');

        if (str_starts_with($imagePath, 'images/content/uploads/')) {
            $imagePath = str_replace('images/content/uploads/', 'images/uploads/', $imagePath);
        }

        if (str_contains($imagePath, 'uploads/')) {
            return $this->resolveUploadsUrl($imagePath);
        }

        if (str_starts_with($imagePath, 'images/')) {
            return $this->resolveUploadsUrl($imagePath);
        }

        return asset('images/content/' . $imagePath);
    }

    protected function resolveUploadsUrl(string $path): string
    {
        $normalized = str_replace('\\', '/', ltrim($path, '/'));
        $primaryBase = rtrim(config('app.uploads_base_url', config('app.url')), '/');
        $fallbackBase = rtrim(config('app.uploads_fallback_base_url', 'https://woodstream.online'), '/');

        $base = File::exists(public_path($normalized)) ? $primaryBase : $fallbackBase;

        return $base . '/' . $normalized;
    }

    public function getNameAttribute()
    {
        $attrs = $this->getAttributes();
        return $attrs['name'] ?? $attrs['header'] ?? '';
    }

    public function getTextAttribute()
    {
        $attrs = $this->getAttributes();
        return $attrs['text'] ?? $attrs['content'] ?? '';
    }

    public function getTitleAttribute()
    {
        $attrs = $this->getAttributes();
        $title = $attrs['name'] ?? $attrs['header'] ?? '';
        return html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public function getTagsAttribute($value)
    {
        if ($value === null || $value === '') {
            return '';
        }
        return html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public function getExcerptAttribute()
    {
        $text = $this->text;
        if (!$text) {
            return '';
        }
        
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        return mb_substr($text, 0, 150) . '...';
    }
}
