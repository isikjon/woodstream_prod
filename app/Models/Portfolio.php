<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

class Portfolio extends Model
{
    protected $table = 'page_galleries';
    
    protected $connection = 'production';
    
    protected $fillable = [
        'page_id',
        'title',
        'images',
    ];

    protected $casts = [
        'images' => 'array',
    ];

    protected $appends = [
        'image_paths'
    ];

    public function scopeActive($query)
    {
        return $query->whereNotNull('images');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    public function getImagePathsAttribute()
    {
        if (!$this->images || !is_array($this->images)) {
            return [];
        }

        $primaryBase = rtrim(config('app.uploads_base_url', config('app.url')), '/');
        $fallbackBase = rtrim(config('app.uploads_fallback_base_url', 'https://woodstream.online'), '/');

        return array_map(function($image) use ($primaryBase, $fallbackBase) {
            if (str_starts_with($image, 'http')) {
                $normalized = preg_replace('/^https?:\/\/[^\/]+/i', $primaryBase, $image);
                $normalized = str_replace('/images/content/images/uploads/', '/images/uploads/', $normalized);
                return $normalized;
            }
            
            $image = ltrim($image, '/');
            
            if (str_contains($image, 'images/content/images/uploads/')) {
                $image = str_replace('images/content/images/uploads/', 'images/uploads/', $image);
            } elseif (str_contains($image, 'images/content/uploads/')) {
                $image = str_replace('images/content/uploads/', 'images/uploads/', $image);
            } elseif (str_starts_with($image, 'images/content/')) {
                $image = str_replace('images/content/', 'images/', $image);
            } elseif (!str_starts_with($image, 'images/')) {
                $image = 'images/uploads/' . $image;
            }
            
            $relative = ltrim($image, '/');
            $base = File::exists(public_path($relative)) ? $primaryBase : $fallbackBase;

            return $base . '/' . $relative;
        }, $this->images);
    }
}
