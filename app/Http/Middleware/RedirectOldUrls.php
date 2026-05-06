<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectOldUrls
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->path();
        
        // Редиректы со старых URL на новые
        $redirects = [
            // Старые URL товаров
            'tovar' => 'catalog',
            'tovary' => 'catalog',
            'mebel' => 'catalog',
            
            // Старые страницы
            'o-nas' => 'about',
            'kontakty' => 'contacts',
            'dostavka' => 'delivery',
            'remont' => 'repair',
            'otzyvy' => 'reviews',
        ];
        
        // Проверяем точное совпадение
        if (isset($redirects[$path])) {
            return redirect('/' . $redirects[$path], 301);
        }
        
        // Проверяем префикс для старых URL товаров
        foreach ($redirects as $old => $new) {
            if (str_starts_with($path, $old . '/')) {
                return redirect(str_replace($old, $new, $path), 301);
            }
        }
        
        // Убираем trailing slash (кроме главной)
        if ($path !== '/' && str_ends_with($path, '/')) {
            return redirect(rtrim($path, '/'), 301);
        }
        
        // Принудительно используем без www
        if (str_starts_with($request->getHost(), 'www.')) {
            return redirect($request->fullUrlWithoutHost($request->host()), 301);
        }
        
        return $next($request);
    }
}

