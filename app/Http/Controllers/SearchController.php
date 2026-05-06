<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\OldProduct;
use App\Models\OldCategory;
use App\Models\OldCity;
use App\Models\OldCountry;
use App\Models\OldStyle;
use App\Services\SearchLogService;
use App\Services\PriceRangeService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Builder;

class SearchController extends Controller
{
    protected $searchLogService;
    protected $priceRangeService;
    
    public function __construct(SearchLogService $searchLogService, PriceRangeService $priceRangeService)
    {
        $this->searchLogService = $searchLogService;
        $this->priceRangeService = $priceRangeService;
    }
    
    public function autocomplete(Request $request)
    {
        try {
            $query = $request->get('q', '');
            
            if (mb_strlen($query) < 2) {
                return response()->json([]);
            }

            $cacheKey = 'search_online_' . md5($query);
            
            $products = Cache::remember($cacheKey, 600, function() use ($query) {
                $productsQuery = OldProduct::where('online', 1)
                    ->where(function($q) use ($query) {
                        $q->where('name', 'LIKE', "%{$query}%")
                          ->orWhere('model', 'LIKE', "%{$query}%");
                    })
                    ->orderByRaw("CASE 
                        WHEN name LIKE ? THEN 1
                        WHEN model LIKE ? THEN 2
                        ELSE 3
                    END", ["{$query}%", "{$query}%"])
                    ->orderBy('priority', 'desc')
                    ->orderBy('id', 'desc')
                    ->limit(8)
                    ->get(['id', 'name', 'model', 'price', 'special', 'availability', 'avatar']);
                
                return $productsQuery;
            });
            
            $results = $products->map(function($product) {
                $statusText = $this->getStatusText($product->availability);
                
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'code' => $product->model ?: '',
                    'price' => $product->display_price,
                    'status' => $statusText,
                    'url' => $product->url,
                    'image' => $product->main_image ?? null,
                ];
            });
            
            if ($products->isNotEmpty()) {
                $firstProduct = $products->first();
                $this->searchLogService->logSearch($query, $firstProduct->id, $request->ip(), $request->userAgent());
            } else {
                $this->searchLogService->logSearch($query, null, $request->ip(), $request->userAgent());
            }
            
            return response()->json($results);
        } catch (\Exception $e) {
            \Log::error('SearchController: Ошибка автокомплита: ' . $e->getMessage());
            \Log::error('SearchController: Stack trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Ошибка поиска'], 500);
        }
    }

    protected function getStatusText($availability)
    {
        return match($availability) {
            5 => 'Продан',
            7 => 'В наличии',
            8 => 'Под заказ',
            9 => 'Забронировано',
            10 => 'Скоро в продаже',
            11 => 'Под реставрацию',
            default => 'В наличии',
        };
    }
    
    public function popular()
    {
        try {
            $randomProducts = Cache::remember('search_random_products', 1800, function() {
                $products = OldProduct::where('online', 1)
                    ->inRandomOrder()
                    ->limit(6)
                    ->get(['id', 'name', 'model', 'price', 'special', 'availability', 'avatar', 'slug']);
                
                return $products;
            });

            $results = $randomProducts->map(function($product) {
                try {
                    $statusText = $this->getStatusText($product->availability);
                    
                    $url = null;
                    try {
                        $url = $product->url;
                    } catch (\Exception $e) {
                        $slug = $product->slug ?: \Str::slug($product->name);
                        $url = route('product.show', ['id' => $product->id, 'slug' => $slug]);
                    }
                    
                    $image = null;
                    try {
                        $image = $product->main_image;
                    } catch (\Exception $e) {
                    }
                    
                    return [
                        'id' => $product->id,
                        'name' => $product->name ?? '',
                        'code' => $product->model ?: '',
                        'price' => $product->display_price,
                        'status' => $statusText,
                        'url' => $url,
                        'image' => $image,
                    ];
                } catch (\Exception $e) {
                    return null;
                }
            })->filter();

            return response()->json($results);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Ошибка загрузки товаров'], 500);
        }
    }
    
    public function logClick(Request $request)
    {
        $productId = $request->get('product_id');
        if ($productId) {
            $this->searchLogService->logClick($productId, $request->ip(), $request->userAgent());
        }
        return response()->json(['success' => true]);
    }
    
    /**
     * Запрос результатов поиска (без пагинации).
     */
    protected function buildSearchProductsQuery(Request $request, string $searchQuery): Builder
    {
        $productsQuery = OldProduct::with(['categories', 'city', 'country', 'status', 'styles'])
            ->where('online', 1)
            ->where(function ($q) use ($searchQuery) {
                $q->where('name', 'LIKE', "%{$searchQuery}%")
                    ->orWhere('model', 'LIKE', "%{$searchQuery}%")
                    ->orWhere('description', 'LIKE', "%{$searchQuery}%");
            });

        if ($request->has('status') && is_array($request->status)) {
            $statusMap = [
                'available' => 7,
                'sold' => 5,
                'coming_soon' => 10,
                'custom_order' => 8,
                'reserved' => 9,
                'restoration' => 11,
            ];

            $statusIds = array_map(function ($status) use ($statusMap) {
                return $statusMap[$status] ?? null;
            }, $request->status);

            $statusIds = array_filter($statusIds);

            if (! empty($statusIds)) {
                $productsQuery->whereIn('availability', $statusIds);
            }
        }

        if ($request->has('city') && is_array($request->city)) {
            $cityIds = OldCity::whereIn('name', $request->city)->pluck('id');
            if ($cityIds->isNotEmpty()) {
                $productsQuery->whereIn('city_id', $cityIds);
            }
        }

        if ($request->has('categories') && is_array($request->categories)) {
            $productsQuery->whereHas('categories', function ($q) use ($request) {
                $q->whereIn('categories.id', $request->categories);
            });
        }

        if ($request->has('style') && is_array($request->style)) {
            $productsQuery->whereHas('styles', function ($q) use ($request) {
                $q->whereIn('styles.name', $request->style);
            });
        }

        if ($request->has('country') && is_array($request->country)) {
            $countryIds = OldCountry::whereIn('name', $request->country)->pluck('id');
            if ($countryIds->isNotEmpty()) {
                $productsQuery->whereIn('id_country', $countryIds);
            }
        }

        if ($request->has('price_range') && is_array($request->price_range)) {
            $this->priceRangeService->applyFilter($productsQuery, $request->price_range);
        } elseif ($request->has('price_from') || $request->has('price_to')) {
            if ($request->has('price_from') && $request->price_from) {
                $productsQuery->where('price', '>=', $request->price_from);
            }

            if ($request->has('price_to') && $request->price_to) {
                $productsQuery->where('price', '<=', $request->price_to);
            }
        }

        $productsQuery->orderByRaw('CASE 
                WHEN availability IN (7, 8) THEN 1
                WHEN availability = 5 THEN 3
                ELSE 2
            END');

        $productsQuery->orderByRaw('CASE WHEN manual_priority IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('manual_priority', 'desc');

        return $productsQuery
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');
    }

    public function results(Request $request)
    {
        $searchQuery = trim($request->get('q', ''));

        if (mb_strlen($searchQuery) < 2) {
            return redirect()->route('catalog');
        }

        $productsQuery = $this->buildSearchProductsQuery($request, $searchQuery);

        $products = $productsQuery
            ->paginate(24)
            ->appends($request->except('page'));

        $firstProduct = $products->first();
        $this->searchLogService->logSearch($searchQuery, $firstProduct->id ?? null, $request->ip(), $request->userAgent());

        $categories = OldCategory::whereNull('parent_id')
            ->where('name', 'Винтажная мебель')
            ->with('children')
            ->get();

        $cities = OldCity::whereNotIn('name', ['Санкт-Петербург'])
            ->orderBy('name')
            ->pluck('name')
            ->filter();
        $styles = OldStyle::orderBy('name')->pluck('name')->filter();
        $countries = OldCountry::orderBy('name')->pluck('name')->filter();
        $priceRanges = $this->priceRangeService->getRanges();

        return view('catalog.index', [
            'products' => $products,
            'searchQuery' => $searchQuery,
            'category' => null,
            'cities' => $cities,
            'styles' => $styles,
            'countries' => $countries,
            'priceRanges' => $priceRanges,
            'categories' => $categories,
        ]);
    }

    /**
     * Подгруз товаров на странице поиска (Показать ещё).
     */
    public function loadMore(Request $request)
    {
        app()->instance('image_context', 'catalog');

        $request->validate([
            'q' => 'required|string|min:2',
            'offset' => 'nullable|integer|min:0',
            'limit' => 'nullable|integer|min:1|max:24',
        ]);

        $searchQuery = trim($request->input('q', ''));
        $offset = (int) $request->input('offset', 0);
        $limit = min(24, max(1, (int) $request->input('limit', config('products.load_more_batch', 9))));

        try {
            $query = $this->buildSearchProductsQuery($request, $searchQuery);
            $total = (clone $query)->count('products.id');
            $products = (clone $query)->offset($offset)->limit($limit)->get();

            $html = '';
            foreach ($products as $product) {
                $html .= view('catalog.partials.product-card', ['product' => $product])->render();
            }

            $loadedTo = $offset + $products->count();

            return response()->json([
                'success' => true,
                'html' => $html,
                'count' => $products->count(),
                'loadedTotal' => $loadedTo,
                'total' => $total,
                'hasMore' => $loadedTo < $total,
            ]);
        } catch (\Exception $e) {
            \Log::error('SearchController::loadMore: ' . $e->getMessage());

            return response()->json(['success' => false, 'message' => 'Ошибка загрузки'], 500);
        }
    }
}
