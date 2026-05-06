<?php

namespace App\Http\Controllers;

use App\Models\OldProduct;
use App\Models\OldCategory;
use App\Models\Blog;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index()
    {
        $sitemap = '<?xml version="1.0" encoding="UTF-8"?>';
        $sitemap .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
        
        // ===== СТАТИЧЕСКИЕ СТРАНИЦЫ =====
        $pages = [
            ['url' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['url' => route('catalog'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['url' => route('about'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['url' => route('contacts'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['url' => route('delivery'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['url' => route('repair'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['url' => route('reviews'), 'priority' => '0.6', 'changefreq' => 'weekly'],
            ['url' => route('antique'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['url' => route('designers'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['url' => route('restaurant'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['url' => route('online'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['url' => route('order'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['url' => route('blog'), 'priority' => '0.7', 'changefreq' => 'weekly'],
        ];
        
        foreach ($pages as $page) {
            $sitemap .= '<url>';
            $sitemap .= '<loc>' . htmlspecialchars($page['url']) . '</loc>';
            $sitemap .= '<lastmod>' . now()->toAtomString() . '</lastmod>';
            $sitemap .= '<changefreq>' . $page['changefreq'] . '</changefreq>';
            $sitemap .= '<priority>' . $page['priority'] . '</priority>';
            $sitemap .= '</url>';
        }
        
        // ===== ВСЕ КАТЕГОРИИ =====
        $categories = OldCategory::orderBy('parent_id')->orderBy('name')->get();
        foreach ($categories as $category) {
            if (!$category->slug) continue;
            
            try {
                $url = route('catalog.category', $category->slug);
                $priority = ($category->parent_id == 0 || $category->parent_id === null) ? '0.85' : '0.80';
                
                $sitemap .= '<url>';
                $sitemap .= '<loc>' . htmlspecialchars($url) . '</loc>';
                $sitemap .= '<lastmod>' . now()->toAtomString() . '</lastmod>';
                $sitemap .= '<changefreq>daily</changefreq>';
                $sitemap .= '<priority>' . $priority . '</priority>';
                $sitemap .= '</url>';
            } catch (\Exception $e) {
                continue;
            }
        }
        
        // ===== ВСЕ ТОВАРЫ =====
        $products = OldProduct::where('online', 1)
            ->where('availability', '!=', 5)
            ->orderBy('updated_at', 'desc')
            ->get();
            
        foreach ($products as $product) {
            $sitemap .= '<url>';
            $sitemap .= '<loc>' . htmlspecialchars($product->url) . '</loc>';
            $sitemap .= '<lastmod>' . $product->updated_at->toAtomString() . '</lastmod>';
            $sitemap .= '<changefreq>weekly</changefreq>';
            $sitemap .= '<priority>0.8</priority>';
            
            if ($product->main_image) {
                $sitemap .= '<image:image>';
                $sitemap .= '<image:loc>' . htmlspecialchars($product->main_image) . '</image:loc>';
                $sitemap .= '<image:title>' . htmlspecialchars($product->name) . '</image:title>';
                $sitemap .= '</image:image>';
            }
            
            $sitemap .= '</url>';
        }
        
        // ===== ВСЕ СТАТЬИ БЛОГА =====
        $posts = Blog::publicBlog()
            ->orderBy('created_at', 'desc')
            ->get();
            
        foreach ($posts as $post) {
            if (!$post->slug) continue;
            
            try {
                $url = route('blog.show', $post->slug);
                
                $sitemap .= '<url>';
                $sitemap .= '<loc>' . htmlspecialchars($url) . '</loc>';
                $sitemap .= '<lastmod>' . ($post->updated_at ?? now())->toAtomString() . '</lastmod>';
                $sitemap .= '<changefreq>monthly</changefreq>';
                $sitemap .= '<priority>0.6</priority>';
                
                if ($post->hasFeaturedImage()) {
                    $sitemap .= '<image:image>';
                    $sitemap .= '<image:loc>' . htmlspecialchars($post->image_url) . '</image:loc>';
                    $sitemap .= '<image:title>' . htmlspecialchars($post->title) . '</image:title>';
                    $sitemap .= '</image:image>';
                }
                
                $sitemap .= '</url>';
            } catch (\Exception $e) {
                continue;
            }
        }
        
        $sitemap .= '</urlset>';

        return response($sitemap, 200)
            ->header('Content-Type', 'application/xml');
    }

    public function pages()
    {
        $sitemap = '<?xml version="1.0" encoding="UTF-8"?>';
        $sitemap .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        
        $pages = [
            // Главная страница
            ['url' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            
            // Каталог
            ['url' => route('catalog'), 'priority' => '0.9', 'changefreq' => 'daily'],
            
            // Основные страницы
            ['url' => route('about'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['url' => route('contacts'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['url' => route('delivery'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['url' => route('repair'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['url' => route('reviews'), 'priority' => '0.6', 'changefreq' => 'weekly'],
            
            // Дополнительные страницы
            ['url' => route('antique'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['url' => route('designers'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['url' => route('restaurant'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['url' => route('online'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['url' => route('order'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            
            // Блог
            ['url' => route('blog'), 'priority' => '0.7', 'changefreq' => 'weekly'],
        ];
        
        foreach ($pages as $page) {
            $sitemap .= '<url>';
            $sitemap .= '<loc>' . htmlspecialchars($page['url']) . '</loc>';
            $sitemap .= '<lastmod>' . now()->toAtomString() . '</lastmod>';
            $sitemap .= '<changefreq>' . $page['changefreq'] . '</changefreq>';
            $sitemap .= '<priority>' . $page['priority'] . '</priority>';
            $sitemap .= '</url>';
        }
        
        $sitemap .= '</urlset>';

        return response($sitemap, 200)
            ->header('Content-Type', 'application/xml');
    }

    public function products()
    {
        $sitemap = '<?xml version="1.0" encoding="UTF-8"?>';
        $sitemap .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
        
        // Получаем только доступные товары (availability = 7 - в наличии, и online = 1)
        $products = OldProduct::where('online', 1)
            ->where('availability', '!=', 5) // Исключаем проданные
            ->orderBy('updated_at', 'desc')
            ->get();

        foreach ($products as $product) {
            $sitemap .= '<url>';
            $sitemap .= '<loc>' . htmlspecialchars($product->url) . '</loc>';
            $sitemap .= '<lastmod>' . $product->updated_at->toAtomString() . '</lastmod>';
            $sitemap .= '<changefreq>weekly</changefreq>';
            $sitemap .= '<priority>0.8</priority>';
            
            // Добавляем основное изображение
            if ($product->main_image) {
                $sitemap .= '<image:image>';
                $sitemap .= '<image:loc>' . htmlspecialchars($product->main_image) . '</image:loc>';
                $sitemap .= '<image:title>' . htmlspecialchars($product->name) . '</image:title>';
                $sitemap .= '</image:image>';
            }
            
            $sitemap .= '</url>';
        }
        
        $sitemap .= '</urlset>';

        return response($sitemap, 200)
            ->header('Content-Type', 'application/xml');
    }

    public function categories()
    {
        $sitemap = '<?xml version="1.0" encoding="UTF-8"?>';
        $sitemap .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        
        // Получаем ВСЕ категории (и родительские, и подкатегории)
        $categories = OldCategory::orderBy('parent_id')->orderBy('name')->get();

        foreach ($categories as $category) {
            if (!$category->slug) continue; // Пропускаем категории без slug
            
            try {
                $url = route('catalog.category', $category->slug);
                
                $sitemap .= '<url>';
                $sitemap .= '<loc>' . htmlspecialchars($url) . '</loc>';
                $sitemap .= '<lastmod>' . now()->toAtomString() . '</lastmod>';
                $sitemap .= '<changefreq>daily</changefreq>';
                
                // Родительские категории важнее
                $priority = ($category->parent_id == 0 || $category->parent_id === null) ? '0.85' : '0.80';
                $sitemap .= '<priority>' . $priority . '</priority>';
                $sitemap .= '</url>';
            } catch (\Exception $e) {
                // Пропускаем категории с ошибками
                continue;
            }
        }
        
        $sitemap .= '</urlset>';

        return response($sitemap, 200)
            ->header('Content-Type', 'application/xml');
    }
    
    public function blog()
    {
        $sitemap = '<?xml version="1.0" encoding="UTF-8"?>';
        $sitemap .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
        
        // Получаем все опубликованные статьи блога
        $posts = Blog::publicBlog()
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($posts as $post) {
            if (!$post->slug) continue; // Пропускаем статьи без slug
            
            try {
                $url = route('blog.show', $post->slug);
                
                $sitemap .= '<url>';
                $sitemap .= '<loc>' . htmlspecialchars($url) . '</loc>';
                $sitemap .= '<lastmod>' . ($post->updated_at ?? now())->toAtomString() . '</lastmod>';
                $sitemap .= '<changefreq>monthly</changefreq>';
                $sitemap .= '<priority>0.6</priority>';
                
                if ($post->hasFeaturedImage()) {
                    $sitemap .= '<image:image>';
                    $sitemap .= '<image:loc>' . htmlspecialchars($post->image_url) . '</image:loc>';
                    $sitemap .= '<image:title>' . htmlspecialchars($post->title) . '</image:title>';
                    $sitemap .= '</image:image>';
                }
                
                $sitemap .= '</url>';
            } catch (\Exception $e) {
                // Пропускаем статьи с ошибками
                continue;
            }
        }
        
        $sitemap .= '</urlset>';

        return response($sitemap, 200)
            ->header('Content-Type', 'application/xml');
    }
}
