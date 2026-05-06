<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class HomeController extends Controller
{
    public function index()
    {
        app()->instance('image_context', 'home');

        $weeklyProducts = \App\Models\OldProduct::where('availability', '!=', 9)
            ->where('availability', '!=', 5)
            ->where('online', 1)
            ->orderByRaw('CASE WHEN manual_priority IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('manual_priority', 'desc')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->limit(8)
            ->get();

        $antiqueProducts = \App\Models\OldProduct::where('availability', '!=', 5)
            ->where('availability', '!=', 9)
            ->where('online', 1)
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get()
            ->shuffle()
            ->take(3);

        try {
            $blogs = Blog::publicBlog()
                ->orderBy('created_at', 'desc')
                ->limit(3)
                ->get();
        } catch (\Exception $e) {
            $blogs = collect();
        }

        $hitProducts = collect();
        try {
            $hitProducts = \App\Models\OldProduct::query()
                ->hits()
                ->limit(8)
                ->get();
        } catch (\Throwable $e) {
            Log::warning('[HOME] Ошибка загрузки хитов', ['error' => $e->getMessage()]);
        }

        return view('home.index', compact('weeklyProducts', 'blogs', 'antiqueProducts', 'hitProducts'));
    }

    public function loadMoreWeeklyProducts(Request $request)
    {
        app()->instance('image_context', 'home');
        $offset = (int) $request->input('offset', 8);
        $limit = (int) $request->input('limit', config('products.load_more_batch', 9));

        $products = \App\Models\OldProduct::where('availability', '!=', 9)
            ->where('availability', '!=', 5)
            ->where('online', 1)
            ->orderByRaw('CASE WHEN manual_priority IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('manual_priority', 'desc')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get();

        $html = '';
        foreach ($products as $product) {
            $html .= view('home.partials.weekly-product', ['product' => $product])->render();
        }

        return response()->json([
            'success' => true,
            'html' => $html,
            'count' => $products->count(),
            'hasMore' => $products->count() >= $limit,
        ]);
    }
}
