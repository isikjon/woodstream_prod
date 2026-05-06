<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TelegramVkPost extends Model
{
    protected $table = 'telegram_vk_posts';

    protected $fillable = [
        'tg_unique_key',
        'tg_channel',
        'tg_message_id',
        'tg_media_group_id',
        'tg_post_url',
        'source',
        'title',
        'text',
        'images',
        'videos',
        'media_keys',
        'raw_payload',
        'status',
        'first_seen_at',
        'last_seen_at',
        'publish_attempts',
        'publish_attempted_at',
        'publish_error',
        'vk_post_id',
        'vk_published_at',
    ];

    protected $casts = [
        'images' => 'array',
        'videos' => 'array',
        'media_keys' => 'array',
        'raw_payload' => 'array',
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'publish_attempted_at' => 'datetime',
        'vk_published_at' => 'datetime',
    ];

    public function isPublished(): bool
    {
        return $this->status === 'published' && !empty($this->vk_post_id);
    }

    public function getConnectionName()
    {
        return env('TGVK_DB_CONNECTION', 'publishing');
    }
}
