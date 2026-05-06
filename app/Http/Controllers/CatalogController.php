<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\OldProduct;
use App\Models\OldCategory;
use App\Models\OldCity;
use App\Models\OldCountry;
use App\Models\OldStyle;
use App\Models\ProductCategoryPriority;
use App\Services\PriceRangeService;
use Illuminate\Database\Eloquent\Builder;

class CatalogController extends Controller
{
    protected $priceRangeService;

    public function __construct(PriceRangeService $priceRangeService)
    {
        $this->priceRangeService = $priceRangeService;
    }

    /**
     * Базовый запрос списка товаров каталога (фильтры + сортировка).
     *
     * @return array{0: Builder, 1: ?OldCategory}
     */
    protected function buildListingQuery(Request $request, ?string $categorySlug): array
    {
        $category = null;
        $query = OldProduct::with(['categories', 'city', 'country', 'status', 'styles'])
            ->where('products.online', 1);

        if ($categorySlug) {
            $category = OldCategory::where('slug', $categorySlug)->first();

            if ($category) {
                $query->whereHas('categories', function ($q) use ($category) {
                    $q->where('categories.id', $category->id);
                });
            } else {
                \Log::warning('CatalogController: Категория не найдена по slug: ' . $categorySlug);
            }
        }

        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('products.name', 'like', '%' . $request->search . '%')
                    ->orWhere('products.description', 'like', '%' . $request->search . '%')
                    ->orWhere('products.model', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->has('status') && is_array($request->status)) {
            $statusMap = [
                'available' => 7,
                'sold' => 5,
                'coming_soon' => 10,
                'custom_order' => 8,
                'reserved' => 9,
                'restoration' => 11,
            ];

            $statusIds = array_filter(array_map(function ($status) use ($statusMap) {
                return $statusMap[$status] ?? null;
            }, $request->status));

            if (! empty($statusIds)) {
                $query->whereIn('products.availability', $statusIds);
            }
        }

        if ($request->has('city') && is_array($request->city)) {
            $cityIds = OldCity::whereIn('name', $request->city)->pluck('id');
            if ($cityIds->isNotEmpty()) {
                $query->whereIn('products.city_id', $cityIds);
            }
        }

        if ($request->has('categories') && is_array($request->categories)) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->whereIn('categories.id', $request->categories);
            });
        }

        if ($request->has('style') && is_array($request->style)) {
            $query->whereHas('styles', function ($q) use ($request) {
                $q->whereIn('styles.name', $request->style);
            });
        }

        if ($request->has('country') && is_array($request->country)) {
            $countryIds = OldCountry::whereIn('name', $request->country)->pluck('id');
            if ($countryIds->isNotEmpty()) {
                $query->whereIn('products.id_country', $countryIds);
            }
        }

        if ($request->has('price_range') && is_array($request->price_range)) {
            $this->priceRangeService->applyFilter($query, $request->price_range);
        } elseif ($request->has('price_from') || $request->has('price_to')) {
            if ($request->has('price_from') && $request->price_from) {
                $query->where('products.price', '>=', $request->price_from);
            }

            if ($request->has('price_to') && $request->price_to) {
                $query->where('products.price', '<=', $request->price_to);
            }
        }

        $categoryId = $category ? $category->id : null;

        $query->select('products.*')
            ->addSelect(\DB::raw('COALESCE((
                SELECT priority 
                FROM product_category_priorities 
                WHERE product_category_priorities.id_product = products.id 
                AND product_category_priorities.availability = products.availability 
                AND product_category_priorities.id_category ' . ($categoryId ? "= {$categoryId}" : 'IS NULL') . '
                LIMIT 1
            ), products.priority, products.id) as effective_priority'));

        $query->orderByRaw('CASE 
                WHEN products.availability IN (7, 8) THEN 1
                WHEN products.availability = 5 THEN 3
                ELSE 2
            END');

        $query->orderByRaw('CASE WHEN products.manual_priority IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('products.manual_priority', 'desc');

        $query->orderBy('products.created_at', 'desc')
            ->orderBy('products.id', 'desc');

        return [$query, $category];
    }

    public function index(Request $request, $categorySlug = null)
    {
        app()->instance('image_context', 'catalog');
        try {
            [$query, $category] = $this->buildListingQuery($request, $categorySlug);

            $products = $query->paginate(24)->appends($request->except('page'));

            if ($category && $products->isEmpty()) {
                \Log::warning('CatalogController: Категория "' . $category->name . '" (id: ' . $category->id . ', slug: ' . $categorySlug . ') найдена, но товаров нет. Проверьте связи в product_relations.');
            }

            $categories = collect();

            $cities = OldCity::whereNotIn('name', ['Санкт-Петербург'])
                ->orderBy('name')
                ->pluck('name')
                ->filter();
            $styles = OldStyle::orderBy('name')->pluck('name')->filter();
            $countries = OldCountry::orderBy('name')->pluck('name')->filter();
            $priceRanges = $this->priceRangeService->getRanges();

            return view('catalog.index', compact(
                'products',
                'category',
                'categories',
                'cities',
                'styles',
                'countries',
                'priceRanges'
            ));
        } catch (\Exception $e) {
            \Log::error('CatalogController: Ошибка подключения к продакшн БД: ' . $e->getMessage());
            abort(500, 'Ошибка подключения к базе данных');
        }
    }

    /**
     * Подгрузка товаров (Показать ещё) — те же фильтры и сортировка, что на странице каталога.
     */
    public function loadMore(Request $request)
    {
        app()->instance('image_context', 'catalog');

        $request->validate([
            'category_slug' => 'nullable|string|max:255',
            'offset' => 'nullable|integer|min:0',
            'limit' => 'nullable|integer|min:1|max:24',
        ]);

        $categorySlug = $request->input('category_slug') ?: null;
        $offset = (int) $request->input('offset', 0);
        $limit = (int) $request->input('limit', config('products.load_more_batch', 9));
        $limit = min(24, max(1, $limit));

        try {
            [$query] = $this->buildListingQuery($request, $categorySlug);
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
            \Log::error('CatalogController::loadMore: ' . $e->getMessage());

            return response()->json(['success' => false, 'message' => 'Ошибка загрузки'], 500);
        }
    }
}
