<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ChatInviteLink extends Model
{
    protected $connection = 'production';

    protected $fillable = [
        'name',
        'token',
        'chat_group',
        'description',
        'conversation_id',
        'created_by_user_id',
        'require_name',
        'is_active',
        'max_uses',
        'uses_count',
        'expires_at',
    ];

    protected $casts = [
        'require_name' => 'boolean',
        'is_active' => 'boolean',
        'max_uses' => 'integer',
        'uses_count' => 'integer',
        'expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (ChatInviteLink $link) {
            if (empty($link->token)) {
                $link->token = self::generateToken();
            }
        });
    }

    public static function generateToken(): string
    {
        do {
            $token = Str::lower(Str::random(24));
        } while (self::query()->where('token', $token)->exists());

        return $token;
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->where(function ($q) {
                $q->whereNull('max_uses')->orWhereColumn('uses_count', '<', 'max_uses');
            });
    }

    public function isUsable(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        if (!is_null($this->max_uses) && $this->uses_count >= $this->max_uses) {
            return false;
        }

        return true;
    }

    public function getPublicUrlAttribute(): string
    {
        return url('/chat/invite/' . $this->token);
    }
}
