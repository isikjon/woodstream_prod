<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PageContent extends Model
{
    protected $connection = 'production';
    
    protected $fillable = [
        'page',
        'key',
        'value',
        'type',
        'group',
        'label',
        'description',
        'order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForPage($query, string $page)
    {
        return $query->where('page', $page);
    }

    public function scopeInGroup($query, string $group)
    {
        return $query->where('group', $group);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('order')->orderBy('id');
    }

    public static function get(string $page, string $key, $default = '')
    {
        return Cache::remember("page_content_{$page}_{$key}", 3600, function () use ($page, $key, $default) {
            $content = static::where('page', $page)
                ->where('key', $key)
                ->where('is_active', true)
                ->first();
            
            return $content ? $content->value : $default;
        });
    }

    public static function getAll(string $page, ?string $group = null)
    {
        $cacheKey = $group ? "page_content_{$page}_{$group}_all" : "page_content_{$page}_all";
        
        return Cache::remember($cacheKey, 3600, function () use ($page, $group) {
            $query = static::where('page', $page)
                ->where('is_active', true)
                ->ordered();
            
            if ($group) {
                $query->where('group', $group);
            }
            
            return $query->get()->pluck('value', 'key');
        });
    }

    protected static function boot()
    {
        parent::boot();
        
        static::saved(function ($model) {
            Cache::forget("page_content_{$model->page}_{$model->key}");
            Cache::forget("page_content_{$model->page}_all");
            if ($model->group) {
                Cache::forget("page_content_{$model->page}_{$model->group}_all");
            }
        });
        
        static::deleted(function ($model) {
            Cache::forget("page_content_{$model->page}_{$model->key}");
            Cache::forget("page_content_{$model->page}_all");
            if ($model->group) {
                Cache::forget("page_content_{$model->page}_{$model->group}_all");
            }
        });
    }
}

