<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\GuestOrderRegistered;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Mobile API для приложения woodstream.online
 *
 * GET /api/mobile/home              — баннеры + категории + свежие товары
 * GET /api/mobile/banners           — список активных баннеров
 * GET /api/mobile/categories        — дерево категорий с иконками
 * GET /api/mobile/products          — список товаров (фильтры: category, available, q, page)
 * GET /api/mobile/products/{id}     — детали товара (все картинки, характеристики, цена)
 * GET /api/mobile/search?q=         — поиск по названию
 */
class MobileController extends Controller
{
    const BASE_URL = 'https://woodstream.online';

    // availability: 7,8,10 = в наличии, 5 = продано
    const AVAILABLE = [7, 8, 10];
    const SOLD = 5;

    // ── Helpers ─────────────────────────────────────────────────────────────

    private function url(?string $path): ?string
    {
        if (!$path) return null;
        $path = ltrim(trim($path), '/');
        return self::BASE_URL . '/' . $path;
    }

    private function parseImages($raw): array
    {
        if (empty($raw)) return [];

        // Может быть строкой (JSON) или уже массивом
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            // Двойное кодирование — встречается в старых записях
            if (is_string($decoded)) {
                $decoded = json_decode($decoded, true);
            }
            $raw = is_array($decoded) ? $decoded : [];
        }

        return array_values(array_filter(
            array_map(fn($img) => $this->url($img), (array) $raw)
        ));
    }

    private function availability(int $code): array
    {
        return match (true) {
            $code === self::SOLD             => ['code' => $code, 'status' => 'sold',      'label' => 'Продано',    'available' => false],
            in_array($code, self::AVAILABLE) => ['code' => $code, 'status' => 'available', 'label' => 'В наличии', 'available' => true],
            default                          => ['code' => $code, 'status' => 'unknown',   'label' => 'Уточняйте', 'available' => null],
        };
    }

    private function formatProduct(object $p, bool $detail = false): array
    {
        $images = $this->parseImages($p->images ?? '');
        $avatar = $this->url($p->avatar ?? null);
        if (!$avatar && !empty($images)) {
            $avatar = $images[0];
        }

        $price = $p->price ? (int) $p->price : null;

        $out = [
            'id'              => $p->id,
            'name'            => $p->name,
            'slug'            => $p->slug ?? null,
            'price'           => $price,
            'price_formatted' => $price ? number_format($price, 0, '.', ' ') . ' ₽' : null,
            'avatar'          => $avatar,
            'availability'    => $this->availability((int) ($p->availability ?? 0)),
            'images'          => $images,
            'special_price'   => isset($p->special) && $p->special > 0 ? (int) $p->special : null,
            'is_hit'          => isset($p->is_hit) ? (bool) $p->is_hit : false,
            'is_new'          => isset($p->created_at) && $p->created_at >= date('Y-m-d H:i:s', strtotime('-30 days')),
        ];

        if ($detail) {
            // Получаем материалы
            $materials = DB::table('product_materials as pm')
                ->join('materials as m', 'm.id', '=', 'pm.id_material')
                ->where('pm.id_product', $p->id)
                ->pluck('m.name')
                ->toArray();

            // Стиль
            $style = null;
            if (!empty($p->id_style)) {
                $style = DB::table('styles')->where('id', $p->id_style)->value('name');
            }

            // Страна происхождения
            $country = null;
            if (!empty($p->id_country)) {
                $country = DB::table('countries')->where('id', $p->id_country)->value('name');
            }

            // Город
            $city = null;
            if (!empty($p->city_id)) {
                $city = DB::table('cities')->where('id', $p->city_id)->value('name');
            }

            // Категория
            $category = null;
            $catRow = DB::table('product_category_priorities as pcp')
                ->join('categories as c', 'c.id', '=', 'pcp.id_category')
                ->where('pcp.id_product', $p->id)
                ->whereNotNull('pcp.id_category')
                ->select('c.id', 'c.name', 'c.slug')
                ->first();
            if ($catRow) {
                $category = ['id' => $catRow->id, 'name' => $catRow->name, 'slug' => $catRow->slug];
            }

            $out += [
                'images'      => $images,
                'description' => $p->description ?? null,
                'size'        => $p->size ?? null,
                'model'       => $p->model ?? null,
                'century'     => $p->century ?? null,
                'video'       => $p->video ?? null,
                'materials'   => $materials,
                'style'       => $style,
                'country'     => $country,
                'city'        => $city,
                'category'    => $category,
                'updated_at'  => $p->updated_at ?? null,
            ];
        }

        return $out;
    }

    // ── Endpoints ────────────────────────────────────────────────────────────

    /**
     * GET /api/mobile/home
     * Главный экран: баннеры + корневые категории + свежие товары в наличии
     */
    public function home()
    {
        $banners = DB::table('banners')
            ->where('is_enabled', 1)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn($b) => [
                'id'                      => $b->id,
                'title'                   => $b->title,
                'text'                    => $b->text,
                'image'                   => $this->url($b->background ?: $b->icon),
                'icon'                    => $this->url($b->icon),
                'link'                    => $b->link,
                'button_text'             => $b->button_text,
                'background_color'        => $b->background_color,
                'text_color'              => $b->text_color,
                'button_background_color' => $b->button_background_color,
                'button_text_color'       => $b->button_text_color,
            ]);

        // Берём preview-фото товара для каждой категории
        $categoryIds = DB::table('categories')->where('status', 1)
            ->orderBy('order')->orderBy('name')->pluck('id');

        // Один запрос: для каждой категории — первое фото из реальных товаров
        $previewRows = DB::table('product_category_priorities as pcp')
            ->join('products as p', 'p.id', '=', 'pcp.id_product')
            ->whereIn('pcp.id_category', $categoryIds)
            ->where('p.online', 1)
            ->whereNotNull('p.avatar')
            ->where('p.avatar', '!=', '')
            
            ->select('pcp.id_category', 'p.avatar')
            ->orderByDesc('p.id')
            ->get()
            ->unique('id_category')
            ->keyBy('id_category');

        $previews = [];
        // Для пустых категорий — fallback: ищем фото товара по первому слову имени категории
        $categoryNames = DB::table('categories')->whereIn('id', $categoryIds)->pluck('name', 'id');
        foreach ($categoryIds as $catId) {
            $row = $previewRows->get($catId);
            if ($row) {
                $previews[$catId] = $this->url($row->avatar);
            } else {
                // Fallback: ищем по первому слову названия категории
                $word = mb_substr(strtok($categoryNames[$catId] ?? '', ' /,'), 0, 5);
                if ($word && mb_strlen($word) >= 4) {
                    $fallback = DB::table('products')
                        ->where('online', 1)
                        ->whereNotNull('avatar')
                        ->where('avatar', '!=', '')
                        ->where('name', 'like', '%' . $word . '%')
                        ->value('avatar');
                    $previews[$catId] = $fallback ? $this->url($fallback) : null;
                } else {
                    $previews[$catId] = null;
                }
            }
        }

        // Берём только категории с реальными товарами
        $catsWithProducts = DB::table('product_category_priorities as pcp')
            ->join('products as p', 'p.id', '=', 'pcp.id_product')
            ->where('p.online', 1)
            ->whereIn('p.availability', self::AVAILABLE)
            ->distinct()
            ->pluck('pcp.id_category')
            ->toArray();

        $categories = DB::table('categories')
            ->where('status', 1)
            ->where(function ($query) use ($catsWithProducts) {
                $query->whereIn('id', $catsWithProducts)
                    ->orWhere('slug', 'novaya-mebel');
            })
            ->orderBy('order')
            ->orderBy('name')
            ->limit(12)
            ->get()
            ->map(fn($c) => [
                'id'           => $c->id,
                'name'         => $c->name,
                'slug'         => $c->slug,
                'icon'         => $this->url($c->ico),
                'preview_image'=> $previews[$c->id] ?? null,
            ]);

        $featured = DB::table('products')
            ->select('id', 'name', 'slug', 'price', 'availability', 'images', 'avatar')
            ->where('online', 1)
            ->whereIn('availability', self::AVAILABLE)
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn($p) => $this->formatProduct($p));

        // ХИТЫ — товары где is_hit = 1
        $hits = DB::table('products')
            ->select('id', 'name', 'slug', 'price', 'availability', 'images', 'avatar', 'is_hit')
            ->where('online', 1)
            ->where('is_hit', 1)
            ->whereIn('availability', self::AVAILABLE)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn($p) => $this->formatProduct($p));

        // НОВИНКИ — последние добавленные (is_new поля нет в БД)
        $newProducts = DB::table('products')
            ->select('id', 'name', 'slug', 'price', 'availability', 'images', 'avatar', 'is_hit')
            ->where('online', 1)
            ->whereIn('availability', self::AVAILABLE)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn($p) => $this->formatProduct($p));

        // ПОПУЛЯРНЫЕ — топ по views_6m, потом views_total
        $popular = DB::table('products')
            ->select('id', 'name', 'slug', 'price', 'availability', 'images', 'avatar', 'is_hit', 'views_total', 'views_6m')
            ->where('online', 1)
            ->whereIn('availability', self::AVAILABLE)
            ->where(function($q) {
                $q->where('views_6m', '>', 0)->orWhere('views_total', '>', 0);
            })
            ->orderByDesc('views_6m')
            ->orderByDesc('views_total')
            ->limit(20)
            ->get()
            ->map(fn($p) => $this->formatProduct($p));

        return response()->json([
            'banners'      => $banners,
            'categories'   => $categories,
            'featured'     => $featured,
            'hits'         => $hits,
            'new_products' => $newProducts,
            'popular'      => $popular,
        ]);
    }

    /**
     * GET /api/mobile/banners
     */
    public function banners()
    {
        $data = DB::table('banners')
            ->where('is_enabled', 1)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn($b) => [
                'id'                      => $b->id,
                'name'                    => $b->name,
                'title'                   => $b->title,
                'text'                    => $b->text,
                'image'                   => $this->url($b->background ?: $b->icon),
                'icon'                    => $this->url($b->icon),
                'link'                    => $b->link,
                'button_text'             => $b->button_text,
                'background_color'        => $b->background_color,
                'text_color'              => $b->text_color,
                'button_background_color' => $b->button_background_color,
                'button_text_color'       => $b->button_text_color,
            ]);

        return response()->json(['data' => $data]);
    }

    /**
     * GET /api/mobile/categories
     * Дерево категорий: корневые + дочерние
     */
    public function categories()
    {
        // Считаем товары на категорию (одним запросом)
        $counts = DB::table('product_category_priorities as pcp')
            ->join('products as p', 'p.id', '=', 'pcp.id_product')
            ->where('p.online', 1)
            ->whereIn('p.availability', [7, 8, 10])
            ->select('pcp.id_category', DB::raw('COUNT(DISTINCT pcp.id_product) as cnt'))
            ->groupBy('pcp.id_category')
            ->pluck('cnt', 'id_category')
            ->toArray();

        // Preview-фото для каждой категории
        $catIds = array_keys($counts);
        $previewMap = [];
        if (!empty($catIds)) {
            $rows = DB::table('product_category_priorities as pcp')
                ->join('products as p', 'p.id', '=', 'pcp.id_product')
                ->where('p.online', 1)
                ->whereIn('p.availability', [7, 8, 10])
                ->where('p.avatar', '!=', '')
                ->whereNotNull('p.avatar')
                ->whereIn('pcp.id_category', $catIds)
                ->select('pcp.id_category', 'p.avatar')
                ->orderByDesc('p.id')
                ->get()->unique('id_category')->keyBy('id_category');
            foreach ($catIds as $cid) {
                $r = $rows->get($cid);
                $previewMap[$cid] = $r ? $this->url($r->avatar) : null;
            }
        }

        // Включаем ВСЕ категории (в т.ч. родительские с status=0) для построения дерева
        $all = DB::table('categories')
            ->where(function($q) {
                $q->where('status', 1)
                  ->orWhereIn('id', function($sub) {
                      $sub->select('parent_id')
                          ->from('categories')
                          ->whereNotNull('parent_id');
                  });
            })
            ->orderBy('order')
            ->orderBy('name')
            ->get()
            ->map(fn($c) => [
                'id'            => $c->id,
                'name'          => $c->name,
                'slug'          => $c->slug,
                'icon'          => $this->url($c->ico),
                'parent_id'     => $c->parent_id,
                'description'   => $c->description,
                'product_count' => (int) ($counts[$c->id] ?? 0),
                'preview_image' => $previewMap[$c->id] ?? null,
                'children'      => [],
            ]);

        // Строим дерево двумя проходами чтобы не потерять детей
        $items = [];
        foreach ($all as $cat) {
            $items[$cat['id']] = $cat;
        }

        // Проход 1: прикрепляем детей к родителям
        foreach ($items as $id => &$cat) {
            $pid = $cat['parent_id'];
            if ($pid && isset($items[$pid])) {
                $items[$pid]['children'][] = &$cat;
            }
        }
        unset($cat);

        // Проход 2: собираем корневые ноды (parent_id нет или родитель вне списка)
        $roots = [];
        foreach ($items as $id => $cat) {
            $pid = $cat['parent_id'];
            if (!$pid || !isset($items[$pid])) {
                $roots[] = $cat;
            }
        }

        return response()->json(['data' => $roots]);
    }

    /**
     * GET /api/mobile/products
     *
     * Query params:
     *   page        — страница (default 1)
     *   per_page    — товаров на страницу (default 20, max 100)
     *   available   — 1 = только в наличии
     *   category    — slug категории
     *   q           — поиск по названию
     *   sort        — new|price_asc|price_desc (default new)
     */
    public function products(Request $request)
    {
        $perPage  = min((int) $request->get('per_page', 20), 100);
        $page     = max((int) $request->get('page', 1), 1);
        $q        = trim($request->get('q', ''));
        $onlyAvail = $request->boolean('available', false);
        $catSlug  = $request->get('category', '');
        $sort     = $request->get('sort', 'new');
        $priceMin = $request->get('price_min');
        $priceMax = $request->get('price_max');
        $onlyHit  = $request->boolean('is_hit', false);
        $onlySale = $request->boolean('is_sale', false);

        $query = DB::table('products')
            ->select('id', 'name', 'slug', 'price', 'special', 'availability', 'images', 'avatar', 'size', 'century', 'is_hit', 'created_at')
            ->where('online', 1)
            ->whereNotNull('price')
            ->where('price', '>', 0);

        if ($onlyAvail) {
            $query->whereIn('availability', self::AVAILABLE);
        }

        if ($q) {
            $query->where('name', 'like', '%' . $q . '%');
        }

        // Фильтр по категории
        if ($catSlug) {
            $cat = DB::table('categories')->where('slug', $catSlug)->where('status', 1)->first();
            if ($cat) {
                $catIds = DB::table('categories')
                    ->where('parent_id', $cat->id)
                    ->pluck('id')
                    ->push($cat->id)
                    ->unique()
                    ->toArray();

                $productIds = DB::table('product_category_priorities')
                    ->whereIn('id_category', $catIds)
                    ->pluck('id_product')
                    ->unique()
                    ->toArray();

                if (!empty($productIds)) {
                    $query->whereIn('id', $productIds);
                } else {
                    // Категория есть, но товаров не найдено через priorities
                    return response()->json([
                        'data' => [],
                        'meta' => ['total' => 0, 'page' => $page, 'per_page' => $perPage, 'pages' => 0],
                    ]);
                }
            }
        }

        // Фильтр по цене
        if ($priceMin !== null) { $query->whereRaw('CAST(price AS UNSIGNED) >= ?', [(int) $priceMin]); }
        if ($priceMax !== null) { $query->whereRaw('CAST(price AS UNSIGNED) <= ?', [(int) $priceMax]); }

        // Хиты
        if ($onlyHit) { $query->where('is_hit', 1); }

        // Акции
        if ($onlySale) { $query->whereNotNull('special')->where('special', '>', 0)->whereRaw('CAST(special AS UNSIGNED) < CAST(price AS UNSIGNED)'); }

        // Сортировка
        match ($sort) {
            'price_asc'  => $query->orderByRaw('CAST(price AS UNSIGNED) ASC'),
            'price_desc' => $query->orderByRaw('CAST(price AS UNSIGNED) DESC'),
            default      => $query->orderByDesc('id'),
        };

        $total = $query->count();
        $items = $query
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        return response()->json([
            'data' => $items->map(fn($p) => $this->formatProduct($p)),
            'meta' => [
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage,
                'pages'    => (int) ceil($total / $perPage),
            ],
        ]);
    }

    /**
     * GET /api/mobile/products/{id}
     * Полный детальный объект товара
     */
    public function product(int $id)
    {
        $p = DB::table('products')
            ->where('id', $id)
            ->where('online', 1)
            ->first();

        if (!$p) {
            return response()->json(['error' => 'Товар не найден'], 404);
        }

        // Трекинг просмотра — объединяем счётчики сайта и приложения
        app(\App\Services\ProductViewTracker::class)->record($id);

        return response()->json(['data' => $this->formatProduct($p, true)]);
    }

    /**
     * GET /api/mobile/search?q=текст
     */
    public function search(Request $request)
    {
        $q          = trim($request->get('q', ''));
        $sort       = $request->get('sort', 'new');
        $onlyAvail  = $request->boolean('available', false);

        if (mb_strlen($q) < 2) {
            return response()->json([
                'data' => [],
                'meta' => ['total' => 0, 'query' => $q],
            ]);
        }

        $query = DB::table('products')
            ->select('id', 'name', 'slug', 'price', 'availability', 'images', 'avatar')
            ->where('online', 1)
            ->where('name', 'like', '%' . $q . '%');

        if ($onlyAvail) {
            $query->whereIn('availability', self::AVAILABLE);
        }

        match ($sort) {
            'price_asc'  => $query->orderByRaw('CAST(price AS UNSIGNED) ASC'),
            'price_desc' => $query->orderByRaw('CAST(price AS UNSIGNED) DESC'),
            default      => $query->orderByDesc('id'),
        };

        $items = $query->limit(80)->get();

        return response()->json([
            'data' => $items->map(fn($p) => $this->formatProduct($p)),
            'meta' => ['total' => $items->count(), 'query' => $q],
        ]);
    }
    /**
     * GET /api/mobile/new
     * Новинки — товары добавленные за последние 30 дней
     */
    public function newArrivals(Request $request)
    {
        $days    = min((int) $request->get('days', 30), 365);
        $perPage = min((int) $request->get('per_page', 20), 100);
        $page    = max((int) $request->get('page', 1), 1);

        $query = DB::table('products')
            ->select('id', 'name', 'slug', 'price', 'special', 'availability', 'images', 'avatar', 'created_at', 'is_hit')
            ->where('online', 1)
            ->whereIn('availability', self::AVAILABLE)
            ->where('created_at', '>=', now()->subDays($days))
            ->orderByDesc('created_at');

        $total = $query->count();
        $items = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return response()->json([
            'data' => $items->map(fn($p) => $this->formatProduct($p)),
            'meta' => [
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage,
                'pages'    => (int) ceil($total / max($perPage, 1)),
                'days'     => $days,
            ],
        ]);
    }

    /**
     * GET /api/mobile/sale
     * Акции/Скидки — товары где special > 0 и special < price
     */
    public function sale(Request $request)
    {
        $perPage = min((int) $request->get('per_page', 20), 100);
        $page    = max((int) $request->get('page', 1), 1);

        $query = DB::table('products')
            ->select('id', 'name', 'slug', 'price', 'special', 'availability', 'images', 'avatar')
            ->where('online', 1)
            ->whereIn('availability', self::AVAILABLE)
            ->whereRaw('special > 0')
            ->whereRaw('CAST(special AS UNSIGNED) < CAST(price AS UNSIGNED)')
            ->orderByRaw('(1 - CAST(special AS UNSIGNED) / CAST(price AS UNSIGNED)) DESC');

        $total = $query->count();
        $items = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();

        return response()->json([
            'data' => $items->map(fn($p) => $this->formatProduct($p)),
            'meta' => [
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage,
                'pages'    => (int) ceil($total / max($perPage, 1)),
            ],
        ]);
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  MOBILE AUTH + CABINET  (добавлено)
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * POST /api/mobile/auth/register
     * Body: {name, phone, email, password}
     */
    public function authRegister(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'phone'    => 'required|string|max:50|unique:production.clients,phone',
            'email'    => 'required|email|max:255|unique:production.clients,email',
            'password' => 'required|string|min:6',
        ]);

        $token = \Illuminate\Support\Str::random(64);

        $id = DB::connection('production')->table('clients')->insertGetId([
            'name'         => $validated['name'],
            'phone'        => $validated['phone'],
            'email'        => $validated['email'],
            'password'     => \Illuminate\Support\Facades\Hash::make($validated['password']),
            'mobile_token' => $token,
            'mobile_token_expires_at' => date('Y-m-d H:i:s', strtotime('+30 days')),
            'subscription' => 1,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        $client = DB::connection('production')->table('clients')->find($id);

        // Проверить является ли клиент менеджером
        $phoneSuffix = substr(preg_replace('/\D/', '', $client->phone ?? ''), -10);
        $manager = \App\Models\DutyManager::where('is_active', 1)
            ->get()
            ->first(function ($m) use ($phoneSuffix) {
                $mSuffix = substr(preg_replace('/\D/', '', $m->phone ?? ''), -10);
                return $mSuffix === $phoneSuffix;
            });
        $managerToken = null;
        if ($manager) {
            if (!$manager->manager_mobile_token) {
                $manager->manager_mobile_token = bin2hex(random_bytes(32));
                $manager->save();
            }
            $managerToken = $manager->manager_mobile_token;
        }

        return response()->json([
            'token'         => $token,
            'manager_token' => $managerToken,
            'manager_name'  => $manager ? $manager->name : null,
            'client'        => [
                'id'    => $client->id,
                'name'  => $client->name,
                'phone' => $client->phone,
                'email' => $client->email,
            ],
        ], 201);
    }

    /**
     * POST /api/mobile/auth/login
     * Body: {login, password}  — login = phone или email
     */
    public function authLogin(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'login'    => 'required|string',
            'password' => 'required|string',
        ]);

        $login = trim($request->input('login'));

        $client = DB::connection('production')
            ->table('clients')
            ->where(function ($q) use ($login) {
                $q->where('email', $login)
                  ->orWhere('phone', $login);
            })
            ->first();

        if (!$client || !\Illuminate\Support\Facades\Hash::check($request->input('password'), $client->password)) {
            return response()->json(['error' => 'Неверный логин или пароль'], 401);
        }

        $token = \Illuminate\Support\Str::random(64);

        DB::connection('production')
            ->table('clients')
            ->where('id', $client->id)
            ->update(['mobile_token' => $token, 'mobile_token_expires_at' => date('Y-m-d H:i:s', strtotime('+30 days')), 'updated_at' => now()]);

        // Проверить является ли клиент менеджером
        $phoneSuffix = substr(preg_replace('/\D/', '', $client->phone ?? ''), -10);
        $manager = \App\Models\DutyManager::where('is_active', 1)
            ->get()
            ->first(function ($m) use ($phoneSuffix) {
                $mSuffix = substr(preg_replace('/\D/', '', $m->phone ?? ''), -10);
                return $mSuffix === $phoneSuffix;
            });
        $managerToken = null;
        if ($manager) {
            if (!$manager->manager_mobile_token) {
                $manager->manager_mobile_token = bin2hex(random_bytes(32));
                $manager->save();
            }
            $managerToken = $manager->manager_mobile_token;
        }

        return response()->json([
            'token'         => $token,
            'manager_token' => $managerToken,
            'manager_name'  => $manager ? $manager->name : null,
            'client'        => [
                'id'    => $client->id,
                'name'  => $client->name,
                'phone' => $client->phone,
                'email' => $client->email,
            ],
        ]);
    }

    /**
     * POST /api/mobile/auth/logout  [mobile.auth]
     */
    public function authLogout(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');

        DB::connection('production')
            ->table('clients')
            ->where('id', $client->id)
            ->update(['mobile_token' => null, 'mobile_token_expires_at' => null, 'updated_at' => now()]);

        return response()->json(['success' => true]);
    }

    /**
     * GET /api/mobile/profile  [mobile.auth]
     */
    public function profile(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');

        // Получаем данные закреплённого менеджера
        $manager = null;
        if (!empty($client->manager_id)) {
            $managerRow = DB::table('managers')
                ->where('id', $client->manager_id)
                ->where('is_active', 1)
                ->select('id', 'name', 'phone', 'whatsapp', 'telegram')
                ->first();
            if ($managerRow) {
                $manager = [
                    'id'       => $managerRow->id,
                    'name'     => $managerRow->name,
                    'phone'    => $managerRow->phone,
                    'whatsapp' => $managerRow->whatsapp,
                    'telegram' => $managerRow->telegram,
                ];
            }
        }

        return response()->json([
            'id'           => $client->id,
            'name'         => $client->name,
            'phone'        => $client->phone,
            'email'        => $client->email,
            'address'      => $client->address ?? '',
            'subscription' => (bool) $client->subscription,
            'created_at'   => $client->created_at,
            'manager'      => $manager,
        ]);
    }

    /**
     * PUT /api/mobile/profile  [mobile.auth]
     * Body: {name?, phone?, email?}
     */
    public function profileUpdate(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');

        \Log::info('profileUpdate called', ['request' => $request->all(), 'client_id' => $client->id ?? 'null']);
        $rules = [];
        if ($request->has('name'))    $rules['name']    = 'string|max:255';
        if ($request->has('phone'))   $rules['phone']   = 'string|max:50|unique:production.clients,phone,' . $client->id;
        if ($request->has('email'))   $rules['email']   = 'email|max:255|unique:production.clients,email,' . $client->id;
        if ($request->has('address')) $rules['address'] = 'nullable|string|max:500';

        $validated = $request->validate($rules);

        if (!empty($validated)) {
            $validated['updated_at'] = now();
            DB::connection('production')
                ->table('clients')
                ->where('id', $client->id)
                ->update($validated);
        }

        $updated = DB::connection('production')->table('clients')->find($client->id);

        return response()->json([
            'id'           => $updated->id,
            'name'         => $updated->name,
            'phone'        => $updated->phone,
            'email'        => $updated->email,
            'address'      => $updated->address,
            'subscription' => (bool) $updated->subscription,
            'created_at'   => $updated->created_at,
        ]);
    }

    /**
     * POST /api/mobile/order  [mobile.auth]
     * Body: {product_id, comment?}
     */
    public function orderCreate(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');

        $request->validate([
            'product_id' => 'required|integer|min:1',
            'comment'    => 'nullable|string|max:1000',
        ]);

        $productId = (int) $request->input('product_id');
        $comment   = $request->input('comment', '');

        $product = DB::table('products')->find($productId);
        if (!$product) {
            return response()->json(['error' => 'Товар не найден'], 404);
        }

        // Проверяем доступность товара
        if (!in_array((int)($product->availability ?? 0), self::AVAILABLE)) {
            return response()->json(['error' => 'Товар недоступен для заказа', 'code' => 'PRODUCT_UNAVAILABLE'], 422);
        }

        // Audit log
        \Illuminate\Support\Facades\Log::info('mobile.order.create', [
            'client_id' => $client->id,
            'product_id' => $productId,
            'ip' => request()->ip(),
        ]);

        // Используем закреплённого менеджера клиента, если есть; иначе — дежурный
        $managerId = $client->manager_id ?? null;
        if (!$managerId) {
            $dutyData  = app(\App\Services\DutyRosterService::class)->getDuty();
            $managerId = $dutyData['manager_id'] ?? null;
        }

        // Добавляем имя менеджера в комментарий для удобства
        $managerInfo = '';
        if ($client->manager_id) {
            $mgr = DB::table('managers')->where('id', $client->manager_id)->value('name');
            if ($mgr) $managerInfo = " | Менеджер: {$mgr}";
        }

        $orderComment = 'Заявка с мобильного приложения: ' . $client->name . ', тел: ' . $client->phone
            . ($comment ? ', комментарий: ' . $comment : '') . $managerInfo;

        $order = new \App\Models\Request([
            'client_id'  => $client->id,
            'product_id' => $productId,
            'offer'      => $client->name . ' - ' . $client->phone,
            'status'     => 'new',
            'manager_id' => $managerId,
            'comment'    => $orderComment,
            'source'     => 'mobile',
        ]);
        $order->save();

        app(\App\Services\TelegramService::class)->sendOrderNotification([
            'name'       => $client->name,
            'phone'      => $client->phone,
            'email'      => $client->email ?? '',
            'product_id' => $productId,
        ]);

        // Push уведомление клиенту
        app(\App\Services\PushNotificationService::class)->sendToClient(
            $client->id,
            'Заявка принята ✓',
            'Ваша заявка #{->id} отправлена менеджеру. Мы свяжемся с вами.',
            ['type' => 'order', 'id' => (string)$order->id]
        );

        return response()->json(['success' => true, 'order_id' => $order->id], 201);
    }

    /**
     * POST /api/mobile/order/guest  (без auth)

    /**
     * POST /api/mobile/order/batch  [mobile.auth]
     * Body: {product_ids: [1,2,...], comment?}
     * Создаёт один заказ на первый товар, остальные — в комментарий
     */
    public function orderBatch(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');

        $request->validate([
            'product_ids'   => 'required|array|min:1',
            'product_ids.*' => 'required|integer|min:1',
            'comment'       => 'nullable|string|max:1000',
        ]);

        $productIds = array_map('intval', $request->input('product_ids'));
        $comment    = $request->input('comment', '');

        // Получаем все товары
        $products = DB::table('products')->whereIn('id', $productIds)->get()->keyBy('id');

        if ($products->isEmpty()) {
            return response()->json(['error' => 'Товары не найдены'], 404);
        }

        // Основной товар — первый
        $primaryId = $productIds[0];
        $primary   = $products->get($primaryId);
        if (!$primary) {
            $primaryId = $productIds[0];
            $primary   = $products->first();
        }

        // Формируем список товаров для комментария
        $productNames = [];
        foreach ($productIds as $pid) {
            $p = $products->get($pid);
            if ($p) {
                $productNames[] = $p->name . ' (арт. ' . ($p->articul ?? $pid) . ')';
            }
        }
        $productsStr = implode('; ', $productNames);

        $orderComment = 'Заявка с мобильного приложения: ' . $client->name . ', тел: ' . $client->phone
            . '. Товары: ' . $productsStr
            . ($comment ? '. Комментарий: ' . $comment : '');

        \Illuminate\Support\Facades\Log::info('mobile.order.batch', [
            'client_id'   => $client->id,
            'product_ids' => $productIds,
            'ip'          => request()->ip(),
        ]);

        // Используем закреплённого менеджера клиента, если есть; иначе — дежурный
        $managerId = $client->manager_id ?? null;
        if (!$managerId) {
            $dutyData  = app(\App\Services\DutyRosterService::class)->getDuty();
            $managerId = $dutyData['manager_id'] ?? null;
        }

        // Добавляем имя менеджера в комментарий
        $managerInfo = '';
        if ($client->manager_id) {
            $mgr = DB::table('managers')->where('id', $client->manager_id)->value('name');
            if ($mgr) $managerInfo = " | Менеджер: {$mgr}";
        }
        $orderComment .= $managerInfo;

        $order = new \App\Models\Request([
            'client_id'  => $client->id,
            'product_id' => $primaryId,
            'offer'      => $client->name . ' - ' . $client->phone,
            'status'     => 'new',
            'manager_id' => $managerId,
            'comment'    => $orderComment,
            'source'     => 'mobile',
        ]);
        $order->save();

        app(\App\Services\TelegramService::class)->sendOrderNotification([
            'name'       => $client->name,
            'phone'      => $client->phone,
            'email'      => $client->email ?? '',
            'product_id' => $primaryId,
        ]);

        return response()->json(['success' => true, 'order_id' => $order->id], 201);
    }

    /**
     * POST /api/mobile/order/guest  (без auth)
     * Body: {product_id, name, phone, email?, comment?}
     */
    public function orderGuest(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'product_id' => 'required|integer|min:1',
            'name'       => 'required|string|max:255',
            'phone'      => 'required|string|max:50',
            'email'      => 'nullable|email|max:255',
            'comment'    => 'nullable|string|max:1000',
        ]);

        $productId = (int) $request->input('product_id');
        $name      = $request->input('name');
        $phone     = $request->input('phone');
        $email     = $request->input('email', '');
        $comment   = $request->input('comment', '');

        $product = DB::table('products')->find($productId);
        if (!$product) {
            return response()->json(['error' => 'Товар не найден'], 404);
        }

        $dutyData  = app(\App\Services\DutyRosterService::class)->getDuty();
        $managerId = $dutyData['manager_id'] ?? null;

        $orderComment = 'Заявка с мобильного (гость): ' . $name . ', тел: ' . $phone
            . ($comment ? ', комментарий: ' . $comment : '');

        $order = new \App\Models\Request([
            'client_id'  => 0,
            'product_id' => $productId,
            'offer'      => $name . ' - ' . $phone . ($email ? ' (' . $email . ')' : ''),
            'status'     => 'new',
            'manager_id' => $managerId,
            'comment'    => $orderComment,
            'source'     => 'mobile_guest',
        ]);
        $order->save();

        // Auto-register guest as client if email provided
        $accountCreated = false;
        $accountEmail   = null;

        if (!empty($email)) {
            $existingClient = DB::table('clients')->where('email', $email)->first();

            if (!$existingClient) {
                // New client — create account and send email
                $plainPassword = Str::random(8);
                $newClientId = DB::table('clients')->insertGetId([
                    'name'         => $name,
                    'phone'        => $phone,
                    'email'        => $email,
                    'password'     => Hash::make($plainPassword),
                    'subscription' => 1,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);

                Mail::to($email)->send(new GuestOrderRegistered($name, $email, $plainPassword, $product->name));

                $order->update(['client_id' => $newClientId]);
                $accountCreated = true;
                $accountEmail   = $email;
            } else {
                // Existing client — just link order
                $order->update(['client_id' => $existingClient->id]);
            }
        }

        app(\App\Services\TelegramService::class)->sendOrderNotification([
            'name'       => $name,
            'phone'      => $phone,
            'email'      => $email,
            'product_id' => $productId,
        ]);

        $response = ['success' => true, 'account_created' => $accountCreated];
        if ($accountCreated) {
            $response['account_email'] = $accountEmail;
        }

        return response()->json($response);
    }

    /**
     * GET /api/mobile/orders  [mobile.auth]
     * Query: page (default 1), per_page (default 20, max 50)
     */
    public function orderHistory(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $client  = $request->attributes->get('_client');
        $page    = max((int) $request->get('page', 1), 1);
        $perPage = min(max((int) $request->get('per_page', 20), 1), 50);

        $query = DB::connection('production')
            ->table('orders as o')
            ->join('products as p', 'p.id', '=', 'o.product_id')
            ->select(
                'o.id',
                'o.product_id',
                'o.status',
                'o.comment',
                'o.created_at',
                'o.source',
                'p.name as product_name',
                'p.price',
                'p.avatar',
                'p.slug'
            )
            ->where('o.client_id', $client->id)
            ->orderByDesc('o.created_at');

        $total = $query->count();
        $items = $query
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get()
            ->map(function($row) {
                // Парсим список товаров из поля comment
                $items = [];
                $comment = $row->comment ?? '';
                if (preg_match('/Товары:\s*(.+?)(?:\.\s*Комментарий|$)/us', $comment, $m)) {
                    $parts = explode(';', $m[1]);
                    foreach ($parts as $part) {
                        $part = trim($part);
                        if (empty($part)) continue;
                        $art = null;
                        $slug = null;
                        $itemAvatar = null;
                        $itemProductId = null;
                        if (preg_match('/\(арт\.\s*(\d+)\)/u', $part, $am)) {
                            $art = $am[1];
                            $part = trim(preg_replace('/\s*\(арт\.\s*\d+\)/u', '', $part));
                            $product = DB::connection('production')->table('products')->where('id', $art)->select('id', 'slug', 'avatar', 'price')->first();
                            $slug = $product?->slug;
                            $itemAvatar = $product ? $this->url($product->avatar) : null;
                            $itemProductId = $product ? $product->id : null;
                        }
                        $qty = 1;
                        if (preg_match('/\s+(\d+)\s+штук/u', $part, $qm)) {
                            $qty = (int) $qm[1];
                            $part = trim(preg_replace('/\s+\d+\s+штук[а-я]*/u', '', $part));
                        }
                        $itemPrice = isset($product) && $product ? (int)$product->price : null;
                        $items[] = ['name' => $part, 'article' => $art, 'qty' => $qty, 'slug' => $slug, 'avatar' => $itemAvatar, 'product_id' => $itemProductId, 'price' => $itemPrice];
                    }
                }
                if (empty($items)) {
                    $items = [['name' => $row->product_name, 'article' => (string)$row->product_id, 'qty' => 1, 'slug' => $row->slug]];
                }
                // Считаем total_price как сумму цен всех товаров в заказе
                $totalPrice = 0;
                foreach ($items as $item) {
                    if (!empty($item['price'])) {
                        $totalPrice += (int)$item['price'] * ($item['qty'] ?? 1);
                    }
                }
                if ($totalPrice === 0) {
                    $totalPrice = $row->price ? (int)$row->price : 0;
                }

                return [
                    'id'           => $row->id,
                    'product_id'   => $row->product_id,
                    'product_name' => $row->product_name,
                    'price'        => $totalPrice ?: ($row->price ? (int) $row->price : null),
                    'avatar'       => $this->url($row->avatar),
                    'slug'         => $row->slug,
                    'status'       => $row->status,
                    'source'       => $row->source ?? 'site',
                    'items'        => $items,
                    'created_at'   => $row->created_at,
                ];
            });

        return response()->json([
            'data' => $items,
            'meta' => [
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage,
                'pages'    => (int) ceil($total / max($perPage, 1)),
            ],
        ]);
    }



    // ─────────────────────────────────────────────────────────────────────────────
    // GET /api/mobile/order/{id}
    // Middleware: mobile.auth
    // ─────────────────────────────────────────────────────────────────────────────
    public function orderDetail(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');

        $order = DB::connection('production')
            ->table('orders as o')
            ->join('products as p', 'p.id', '=', 'o.product_id')
            ->select(
                'o.id',
                'o.product_id',
                'o.status',
                'o.comment',
                'o.created_at',
                'p.name as product_name',
                'p.price',
                'p.avatar',
                'p.slug'
            )
            ->where('o.id', $id)
            ->where('o.client_id', $client->id)
            ->first();

        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        $statusMap = [
            'new'        => 'Новый',
            'active'     => 'В работе',
            '1'          => 'В работе',
            'processing' => 'В обработке',
            'completed'  => 'Завершён',
            'cancelled'  => 'Отменён',
            'canceled'   => 'Отменён',
            '0'          => 'Отменён',
        ];

        // Парсим список товаров из поля comment
        $items = [];
        $comment = $order->comment ?? '';

        if (preg_match('/Товары:\\s*(.+?)(?:\\.\\s*Комментарий|$)/us', $comment, $m)) {
            $itemsStr = $m[1];
            $parts = explode(';', $itemsStr);
            foreach ($parts as $part) {
                $part = trim($part);
                if (empty($part)) continue;
                $art = null;
                if (preg_match('/\\(арт\\.\\s*(\\d+)\\)/u', $part, $am)) {
                    $art = $am[1];
                    $part = trim(preg_replace('/\\s*\\(арт\\.\\s*\\d+\\)/u', '', $part));
                }
                // Извлекаем количество из названия (напр. "Шкатулка 2 штуки" → qty=2)
                $qty = 1;
                if (preg_match('/\\s+(\\d+)\\s+штук/u', $part, $qm)) {
                    $qty = (int) $qm[1];
                    $part = trim(preg_replace('/\\s+\\d+\\s+штук[а-я]*/u', '', $part));
                }
                // Получаем slug, avatar, product_id по article_id
                $slugVal = null;
                $avatarVal = null;
                $productIdVal = null;
                if ($art) {
                    $prod = DB::connection('production')->table('products')->where('id', $art)->select('id', 'slug', 'avatar', 'price')->first();
                    $slugVal = $prod?->slug;
                    $avatarVal = $prod ? $this->url($prod->avatar) : null;
                    $productIdVal = $prod?->id;
                }
                $items[] = ['name' => $part, 'article' => $art, 'qty' => $qty, 'slug' => $slugVal, 'avatar' => $avatarVal, 'product_id' => $productIdVal];
            }
        }

        // Fallback: если не распарсили — берём из product_id
        if (empty($items)) {
            $items[] = [
                'name'    => $order->product_name,
                'article' => (string) $order->product_id,
                'qty'     => 1,
                'slug'    => $order->slug,
            ];
        }

        return response()->json([
            'data' => [
                'id'           => $order->id,
                'product_id'   => $order->product_id,
                'product_name' => $order->product_name,
                'price'        => $order->price ? (int) $order->price : null,
                'avatar'       => $this->url($order->avatar),
                'slug'         => $order->slug,
                'status'       => $order->status,
                'status_label' => $statusMap[$order->status] ?? $order->status,
                'items'        => $items,
                'created_at'   => $order->created_at,
            ],
        ]);
    }

        // ─────────────────────────────────────────────────────────────────────────────
    // PATCH /api/mobile/order/{id}/cancel
    // Middleware: mobile.auth
    // ─────────────────────────────────────────────────────────────────────────────
    public function orderCancel(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');

        $order = \Illuminate\Support\Facades\DB::table('orders')
            ->where('id', $id)
            ->where('client_id', $client->id)
            ->first();

        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        // Можно отменить только если статус new, 1 (active) или processing
        $cancelable = ['new', '1', 1, 'active', 'processing'];
        if (!in_array($order->status, $cancelable, false)) {
            return response()->json(['error' => 'Order cannot be cancelled'], 400);
        }

        \Illuminate\Support\Facades\DB::table('orders')
            ->where('id', $id)
            ->update(['status' => '0', 'updated_at' => now()]);

        // Push подтверждение отмены клиенту
        app(\App\Services\PushNotificationService::class)->sendToClient(
            $client->id,
            'Заказ отменён',
            "Заказ #{$id} успешно отменён.",
            ['type' => 'order', 'id' => (string)$id, 'status' => 'cancelled']
        );

        return response()->json(['success' => true, 'status' => 'cancelled']);
    }

    /**
     * POST /api/mobile/contact
     * Форма обратной связи (без привязки к товару или с привязкой)
     */
    public function contactRequest(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'name'       => 'required|string|max:255',
            'phone'      => 'required|string|max:50',
            'email'      => 'nullable|email|max:255',
            'message'    => 'nullable|string|max:2000',
            'product_id' => 'nullable|integer|min:1',
        ]);

        $name      = $request->input('name');
        $phone     = $request->input('phone');
        $email     = $request->input('email', '');
        $message   = $request->input('message', '');
        $productId = $request->input('product_id');

        $dutyData  = app(\App\Services\DutyRosterService::class)->getDuty();
        $managerId = $dutyData['manager_id'] ?? null;

        $comment = 'Обратная связь (мобильное приложение): ' . $name . ', тел: ' . $phone
            . ($email ? ', email: ' . $email : '')
            . ($message ? '. Сообщение: ' . $message : '');

        $order = new \App\Models\Request([
            'client_id'  => 0,
            'product_id' => $productId ?? 0,
            'offer'      => $name . ' - ' . $phone,
            'status'     => 'new',
            'manager_id' => $managerId,
            'comment'    => $comment,
            'source'     => 'mobile_contact',
        ]);
        $order->save();

        app(\App\Services\TelegramService::class)->sendOrderNotification([
            'name'       => $name,
            'phone'      => $phone,
            'email'      => $email,
            'product_id' => $productId ?? 0,
        ]);

        return response()->json(['success' => true]);
    }


    // ═══════════════════════════════════════════════════════════
    // CLIENT CHAT METHODS (Mobile App)
    // ═══════════════════════════════════════════════════════════

    /**
     * POST /api/mobile/chat/start
     * Auth: optional (Bearer clients.mobile_token)
     * Body: { product_id?, product_name, message, guest_name?, guest_phone? }
     */
    public function chatStart(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'product_name' => 'nullable|string|max:255',
            'message'      => 'required|string|max:5000',
            'guest_name'   => 'nullable|string|max:100',
            'guest_phone'  => 'nullable|string|max:20',
            'product_id'   => 'nullable|integer',
            'order_id'     => 'nullable|integer',
        ]);

        // Optional auth
        $client   = null;
        $clientId = null;
        $authHeader = $request->header('Authorization');
        if ($authHeader && str_starts_with($authHeader, 'Bearer ')) {
            $token = trim(substr($authHeader, 7));
            $client = DB::connection('production')->table('clients')
                ->where('mobile_token', $token)->first();
            $clientId = $client?->id;
        }

        // Если передан order_id — ищем существующий чат для этого заказа
        if ($clientId && $request->input('order_id')) {
            $existing = \App\Models\Chat::where('client_id', $clientId)
                ->where('order_id', $request->input('order_id'))
                ->whereIn('status', ['active', 'closed'])
                ->orderByDesc('created_at')
                ->first();

            if ($existing) {
                // Если чат активен — просто возвращаем chat_id без дубликата сообщения
                if ($existing->status === 'active') {
                    return response()->json([
                        'chat_id' => $existing->id,
                        'message' => null,
                    ]);
                }

                // Если чат был закрыт — переоткрываем
                if ($existing->status === 'closed') {
                    $existing->status = 'active';
                    $existing->save();
                    \App\Models\MobileChatMessage::create([
                        'chat_id'     => $existing->id,
                        'sender_type' => 'system',
                        'content'     => 'Чат возобновлён.',
                    ]);
                }

                // Добавляем новое сообщение клиента
                $message = \App\Models\MobileChatMessage::create([
                    'chat_id'     => $existing->id,
                    'sender_type' => 'client',
                    'content'     => $request->input('message'),
                ]);

                $this->notifyManagerNewMessage($existing, $message->content, $client);

                return response()->json([
                    'chat_id' => $existing->id,
                    'message' => [
                        'id'          => $message->id,
                        'sender_type' => $message->sender_type,
                        'content'     => $message->content,
                        'created_at'  => $message->created_at,
                    ],
                ]);
            }
        }

        // Если клиент авторизован и передан product_id — ищем существующий чат
        if ($clientId && $request->input('product_id') && !$request->input('order_id')) {
            $existing = \App\Models\Chat::where('client_id', $clientId)
                ->where('product_id', $request->input('product_id'))
                ->whereIn('status', ['active', 'closed'])
                ->orderByDesc('created_at')
                ->first();

            if ($existing) {
                // Если чат активен — просто возвращаем chat_id без дубликата сообщения
                if ($existing->status === 'active') {
                    return response()->json([
                        'chat_id' => $existing->id,
                        'message' => null,
                    ]);
                }

                // Если чат был закрыт — переоткрываем
                if ($existing->status === 'closed') {
                    $existing->status = 'active';
                    $existing->save();
                    \App\Models\MobileChatMessage::create([
                        'chat_id'     => $existing->id,
                        'sender_type' => 'system',
                        'content'     => 'Чат возобновлён.',
                    ]);
                }

                $message = \App\Models\MobileChatMessage::create([
                    'chat_id'     => $existing->id,
                    'sender_type' => 'client',
                    'content'     => $request->input('message'),
                ]);

                $this->notifyManagerNewMessage($existing, $message->content, $client);

                return response()->json([
                    'chat_id' => $existing->id,
                    'message' => [
                        'id'          => $message->id,
                        'sender_type' => $message->sender_type,
                        'content'     => $message->content,
                        'created_at'  => $message->created_at,
                    ],
                ]);
            }
        }

        // Если не нашли — создаём новый чат
        // Приоритет: закреплённый менеджер за клиентом, иначе дежурный
        $managerId = null;
        if ($client && !empty($client->manager_id)) {
            $assignedManager = \App\Models\DutyManager::where('id', $client->manager_id)
                ->where('is_active', 1)
                ->first();
            if ($assignedManager) {
                $managerId = $assignedManager->id;
            }
        }
        if (!$managerId) {
            $dutyService = app(\App\Services\DutyRosterService::class);
            $duty        = $dutyService->getDuty();
            $managerId   = $duty['manager_id'] ?? null;
        }

        // Автозакрепление: если у клиента нет менеджера или его менеджер неактивен — закрепляем текущего
        if ($clientId && $managerId) {
            $needsAssign = false;
            if (empty($client->manager_id)) {
                $needsAssign = true;
            } else {
                $currentAssigned = \App\Models\DutyManager::where('id', $client->manager_id)
                    ->where('is_active', 1)
                    ->first();
                if (!$currentAssigned) {
                    $needsAssign = true;
                }
            }
            if ($needsAssign) {
                DB::connection('production')->table('clients')
                    ->where('id', $clientId)
                    ->update(['manager_id' => $managerId, 'updated_at' => now()]);
            }
        }

        // Create chat
        $chat = \App\Models\Chat::create([
            'client_id'    => $clientId,
            'manager_id'   => $managerId,
            'product_id'   => $request->input('product_id'),
            'order_id'     => $request->input('order_id'),
            'product_name' => $request->input('product_name'),
            'guest_name'   => $request->input('guest_name'),
            'guest_phone'  => $request->input('guest_phone'),
            'status'       => 'active',
        ]);

        // First message
        $message = \App\Models\MobileChatMessage::create([
            'chat_id'     => $chat->id,
            'sender_type' => 'client',
            'content'     => $request->input('message'),
        ]);

        // Notify manager via Telegram
        $this->notifyManagerNewMessage($chat, $message->content, $client);

        return response()->json([
            'chat_id' => $chat->id,
            'message' => [
                'id'          => $message->id,
                'sender_type' => $message->sender_type,
                'content'     => $message->content,
                'created_at'  => $message->created_at,
            ],
        ]);
    }

    /**
     * GET /api/mobile/chats
     * Auth: required (mobile.auth)
     */
    public function chatList(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');

        $chats = \App\Models\Chat::where('client_id', $client->id)
            ->with(['messages' => function ($q) {
                $q->latest('created_at')->limit(1);
            }])
            ->latest('updated_at')
            ->get()
            ->map(function ($chat) {
                $lastMsg = $chat->messages->first();

                $unreadCount = \App\Models\MobileChatMessage::where('chat_id', $chat->id)
                    ->where('sender_type', 'manager')
                    ->whereNull('read_at')
                    ->count();

                $chatManager = $chat->manager_id
                    ? \App\Models\DutyManager::find($chat->manager_id)
                    : null;
                $managerOnline = $chatManager
                    ? \App\Http\Controllers\Api\ManagerController::isOnline($chatManager)
                    : false;

                return [
                    'id'             => $chat->id,
                    'product_name'   => $chat->product_name,
                    'status'         => $chat->status,
                    'unread_count'   => $unreadCount,
                    'created_at'     => $chat->created_at,
                    'manager_online' => $managerOnline,
                    'last_message'   => $lastMsg ? [
                        'content'     => $lastMsg->content,
                        'sender_type' => $lastMsg->sender_type,
                        'created_at'  => $lastMsg->created_at,
                    ] : null,
                ];
            });

        return response()->json(['chats' => $chats]);
    }

    /**
     * GET /api/mobile/chat/{id}/messages?after_id=0
     * Auth: optional — verify chat ownership
     */
    public function chatMessages(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $chat = \App\Models\Chat::findOrFail($id);

        // Verify ownership: if client token present — must match; guests allowed by chat_id
        $authHeader = $request->header('Authorization');
        if ($authHeader && str_starts_with($authHeader, 'Bearer ')) {
            $token = trim(substr($authHeader, 7));
            $client = DB::connection('production')->table('clients')
                ->where('mobile_token', $token)->first();
            if ($client && $chat->client_id && $chat->client_id != $client->id) {
                return response()->json(['error' => 'Forbidden'], 403);
            }
        }

        $afterId = (int) $request->query('after_id', 0);

        // Mark manager messages as read
        \App\Models\MobileChatMessage::where('chat_id', $chat->id)
            ->where('sender_type', 'manager')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = \App\Models\MobileChatMessage::where('chat_id', $chat->id)
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->orderBy('id')
            ->get()
            ->map(fn ($m) => [
                'id'          => $m->id,
                'sender_type' => $m->sender_type,
                'content'     => $m->content,
                'created_at'  => $m->created_at,
            ]);

        return response()->json([
            'messages'    => $messages,
            'chat_status' => $chat->status,
        ]);
    }

    /**
     * POST /api/mobile/chat/{id}/message
     * Auth: optional
     * Body: { content: string }
     */
    public function chatSend(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $request->validate(['content' => 'required|string|max:5000']);

        $chat = \App\Models\Chat::findOrFail($id);

        if ($chat->status === 'closed') {
            // Reopen: клиент пишет в архивный чат → поднимаем в активные
            $chat->status = 'active';
            $chat->save();

            // Добавить системное сообщение о возобновлении
            \App\Models\MobileChatMessage::create([
                'chat_id'     => $chat->id,
                'sender_type' => 'system',
                'content'     => 'Чат возобновлён.',
            ]);

            // Уведомление менеджера произойдёт ниже после создания сообщения клиента
        }

        // Optional auth
        $client = null;
        $authHeader = $request->header('Authorization');
        if ($authHeader && str_starts_with($authHeader, 'Bearer ')) {
            $token = trim(substr($authHeader, 7));
            $client = DB::connection('production')->table('clients')
                ->where('mobile_token', $token)->first();
        }

        $message = \App\Models\MobileChatMessage::create([
            'chat_id'     => $chat->id,
            'sender_type' => 'client',
            'content'     => $request->input('content'),
        ]);

        $chat->updated_at = now();
        $chat->save();

        // Notify manager (Telegram)
        $this->notifyManagerNewMessage($chat, $message->content, $client);

        // Push уведомление менеджеру
        if ($chat->manager_id) {
            app(\App\Services\PushNotificationService::class)->sendToManager(
                $chat->manager_id,
                'Новое сообщение от клиента',
                $request->input('content'),
                ['type' => 'chat', 'id' => (string)$chat->id]
            );
        }

        return response()->json([
            'message' => [
                'id'          => $message->id,
                'sender_type' => $message->sender_type,
                'content'     => $message->content,
                'created_at'  => $message->created_at,
            ],
        ]);
    }

    /**
     * Send Telegram notification to the duty manager assigned to a chat.
     */
    private function notifyManagerNewMessage(\App\Models\Chat $chat, string $messageText, $client = null): void
    {
        try {
            if (!$chat->manager_id) {
                return;
            }

            $manager = \App\Models\DutyManager::find($chat->manager_id);
            if (!$manager || !$manager->telegram_chat_id) {
                return;
            }

            $clientName = null;
            if ($client) {
                $clientName = $client->name ?? $client->phone ?? null;
            }
            $clientName = $clientName ?? $chat->guest_name ?? 'Гость';

            $productName = $chat->product_name ?? 'Не указан';

            $text = "💬 <b>Новое сообщение [Woodstream]</b>\n\n"
                  . "📦 Товар: {$productName}\n"
                  . "👤 Клиент: {$clientName}\n"
                  . "💬 {$messageText}\n\n"
                  . "⚡ Ответьте в приложении Woodstream";

            $botToken = (string) (config('services.telegram.bot_token') ?: env('TELEGRAM_BOT_TOKEN', ''));

            if ($botToken === '') {
                return;
            }

            \Illuminate\Support\Facades\Http::timeout(5)->post(
                "https://api.telegram.org/bot{$botToken}/sendMessage",
                [
                    'chat_id'    => $manager->telegram_chat_id,
                    'text'       => $text,
                    'parse_mode' => 'HTML',
                ]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Chat TG notify failed: ' . $e->getMessage());
        }
    }


    // ── Favorites ────────────────────────────────────────────────────────────

    /**
     * GET /api/mobile/favorites
     * Auth: required (mobile.auth)
     */
    public function favoritesList(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');

        $favorites = DB::table('mobile_favorites as f')
            ->join('products as p', 'p.id', '=', 'f.product_id')
            ->where('f.client_id', $client->id)
            ->select('f.id', 'f.product_id', 'p.name', 'p.price', 'p.special', 'p.avatar')
            ->orderBy('f.created_at', 'desc')
            ->get()
            ->map(function ($row) {
                return [
                    'id'            => $row->id,
                    'product_id'    => $row->product_id,
                    'name'          => $row->name,
                    'price'         => $row->price ? (float) $row->price : null,
                    'special'       => ($row->special && $row->special > 0) ? (float) $row->special : null,
                    'preview_image' => $this->url($row->avatar),
                ];
            });

        return response()->json(['favorites' => $favorites]);
    }

    /**
     * POST /api/mobile/favorites/toggle
     * Auth: required (mobile.auth)
     */
    public function favoritesToggle(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');
        $productId = (int) $request->input('product_id');

        if (!$productId) {
            return response()->json(['error' => 'product_id required'], 422);
        }

        $existing = DB::table('mobile_favorites')
            ->where('client_id', $client->id)
            ->where('product_id', $productId)
            ->first();

        if ($existing) {
            DB::table('mobile_favorites')
                ->where('client_id', $client->id)
                ->where('product_id', $productId)
                ->delete();
            return response()->json(['is_favorite' => false, 'product_id' => $productId]);
        } else {
            DB::table('mobile_favorites')->insert([
                'client_id'  => $client->id,
                'product_id' => $productId,
                'created_at' => now(),
            ]);
            return response()->json(['is_favorite' => true, 'product_id' => $productId]);
        }
    }

    // ── Cart ─────────────────────────────────────────────────────────────────

    private function cartTotal(int $clientId): float
    {
        $items = DB::table('mobile_cart as c')
            ->join('products as p', 'p.id', '=', 'c.product_id')
            ->where('c.client_id', $clientId)
            ->select('c.quantity', 'p.price', 'p.special')
            ->get();

        $total = 0.0;
        foreach ($items as $item) {
            $price = ($item->special && $item->special > 0) ? (float) $item->special : (float) $item->price;
            $total += $price * $item->quantity;
        }
        return $total;
    }

    /**
     * GET /api/mobile/cart
     * Auth: required (mobile.auth)
     */
    public function cartGet(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');

        $items = DB::table('mobile_cart as c')
            ->join('products as p', 'p.id', '=', 'c.product_id')
            ->where('c.client_id', $client->id)
            ->select('c.id', 'c.product_id', 'c.quantity', 'p.name', 'p.price', 'p.special', 'p.avatar')
            ->orderBy('c.created_at', 'desc')
            ->get()
            ->map(function ($row) {
                return [
                    'id'            => $row->id,
                    'product_id'    => $row->product_id,
                    'quantity'      => $row->quantity,
                    'name'          => $row->name,
                    'price'         => $row->price ? (float) $row->price : null,
                    'special'       => ($row->special && $row->special > 0) ? (float) $row->special : null,
                    'preview_image' => $this->url($row->avatar),
                ];
            });

        return response()->json([
            'items' => $items,
            'total' => $this->cartTotal($client->id),
        ]);
    }

    /**
     * POST /api/mobile/cart/add
     * Auth: required (mobile.auth)
     */
    public function cartAdd(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');
        $productId = (int) $request->input('product_id');
        $quantity  = max(1, (int) $request->input('quantity', 1));

        if (!$productId) {
            return response()->json(['error' => 'product_id required'], 422);
        }

        $existing = DB::table('mobile_cart')
            ->where('client_id', $client->id)
            ->where('product_id', $productId)
            ->first();

        if ($existing) {
            $newQty = $existing->quantity + $quantity;
            DB::table('mobile_cart')
                ->where('client_id', $client->id)
                ->where('product_id', $productId)
                ->update(['quantity' => $newQty, 'updated_at' => now()]);
        } else {
            $newQty = $quantity;
            DB::table('mobile_cart')->insert([
                'client_id'  => $client->id,
                'product_id' => $productId,
                'quantity'   => $newQty,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json([
            'item'  => ['product_id' => $productId, 'quantity' => $newQty],
            'total' => $this->cartTotal($client->id),
        ]);
    }

    /**
     * POST /api/mobile/cart/update
     * Auth: required (mobile.auth)
     */
    public function cartUpdate(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');
        $productId = (int) $request->input('product_id');
        $quantity  = (int) $request->input('quantity', 0);

        if (!$productId) {
            return response()->json(['error' => 'product_id required'], 422);
        }

        if ($quantity <= 0) {
            DB::table('mobile_cart')
                ->where('client_id', $client->id)
                ->where('product_id', $productId)
                ->delete();
            return response()->json([
                'item'  => null,
                'total' => $this->cartTotal($client->id),
            ]);
        }

        DB::table('mobile_cart')
            ->where('client_id', $client->id)
            ->where('product_id', $productId)
            ->update(['quantity' => $quantity, 'updated_at' => now()]);

        return response()->json([
            'item'  => ['product_id' => $productId, 'quantity' => $quantity],
            'total' => $this->cartTotal($client->id),
        ]);
    }

    /**
     * DELETE /api/mobile/cart/remove
     * Auth: required (mobile.auth)
     */
    public function cartRemove(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');
        $productId = (int) $request->input('product_id');

        if (!$productId) {
            return response()->json(['error' => 'product_id required'], 422);
        }

        DB::table('mobile_cart')
            ->where('client_id', $client->id)
            ->where('product_id', $productId)
            ->delete();

        return response()->json([
            'ok'    => true,
            'total' => $this->cartTotal($client->id),
        ]);
    }

    /**
     * DELETE /api/mobile/cart/clear
     * Auth: required (mobile.auth)
     */
    public function cartClear(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');

        DB::table('mobile_cart')
            ->where('client_id', $client->id)
            ->delete();

        return response()->json(['ok' => true]);
    }
    // ─────────────────────────────────────────────────────────────────────────────
    // POST /api/mobile/chat/{id}/close
    // Middleware: mobile.auth
    // ─────────────────────────────────────────────────────────────────────────────
    public function chatClose(\Illuminate\Http\Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $client = $request->attributes->get('_client');

        $chat = \App\Models\Chat::where('id', $id)
            ->where('client_id', $client->id)
            ->firstOrFail();

        if ($chat->status === 'closed') {
            return response()->json(['error' => 'Chat already closed'], 400);
        }

        $chat->status = 'closed';
        $chat->save();

        return response()->json(['success' => true]);
    }


    // ══════════════════════════════════════════════════════════════════════════
    //  SMS AUTH  (sms.ru)
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * POST /api/mobile/auth/send-code
     * Body: { phone }
     */
    public function sendSmsCode(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $phone = preg_replace('/\D/', '', $request->input('phone', ''));
        if (strlen($phone) < 10) {
            return response()->json(['status' => 'error', 'message' => 'Неверный номер телефона'], 422);
        }
        // Нормализуем: 79XXXXXXXXX
        if (strlen($phone) == 10) $phone = '7' . $phone;
        if (substr($phone, 0, 1) == '8') $phone = '7' . substr($phone, 1);

        // Генерируем 4-значный код
        $code = str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $expiresAt = date('Y-m-d H:i:s', time() + 300); // 5 минут

        // Сохраняем в БД (удаляем старые)
        DB::table('sms_codes')->where('phone', $phone)->delete();
        DB::table('sms_codes')->insert([
            'phone'      => $phone,
            'code'       => $code,
            'expires_at' => $expiresAt,
        ]);

        // Отправляем через SMS Aero (тестовый режим)
        $smsService = app(\App\Services\SmsAeroService::class);
        $message = "Ваш код для входа в Woodstream: {$code}";
        $result = $smsService->send($phone, $message, 'SMS Aero', false);

        // Логируем код для тестирования
        \Illuminate\Support\Facades\Log::info("SMS CODE for {$phone}: {$code}");

        // Проверяем есть ли клиент с таким телефоном
        $clientExists = DB::connection('production')
            ->table('clients')
            ->where('phone', 'LIKE', "%{$phone}%")
            ->orWhere('phone', $phone)
            ->exists();

        return response()->json([
            'status'        => 'ok',
            'client_exists' => $clientExists,
            // test_code removed for production mode
        ]);
    }

    /**
     * POST /api/mobile/auth/verify-code
     * Body: { phone, code }
     */
    public function verifySmsCode(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        $phone = preg_replace('/\D/', '', $request->input('phone', ''));
        $code  = $request->input('code', '');

        if (strlen($phone) == 10) $phone = '7' . $phone;
        if (substr($phone, 0, 1) == '8') $phone = '7' . substr($phone, 1);

        $record = DB::table('sms_codes')
            ->where('phone', $phone)
            ->where('code', $code)
            ->where('used', 0)
            ->where('expires_at', '>', now())
            ->first();

        if (!$record) {
            return response()->json(['status' => 'error', 'message' => 'Неверный код или код истёк'], 422);
        }

        // Помечаем код как использованный
        DB::table('sms_codes')->where('id', $record->id)->update(['used' => 1]);

        // Ищем клиента по телефону (разные форматы)
        $phoneSuffix = substr($phone, -10);
        $client = DB::connection('production')
            ->table('clients')
            ->where(function ($q) use ($phone, $phoneSuffix) {
                $q->where('phone', $phone)
                  ->orWhere('phone', '+' . $phone)
                  ->orWhere('phone', '8' . substr($phone, 1))
                  ->orWhere(DB::raw("RIGHT(REGEXP_REPLACE(phone, '[^0-9]', ''), 10)"), $phoneSuffix);
            })
            ->first();

        if (!$client) {
            // Новый клиент — создаём запись
            $clientId = DB::connection('production')->table('clients')->insertGetId([
                'phone'      => $phone,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $client = DB::connection('production')->table('clients')->where('id', $clientId)->first();
            $isNew  = true;
        } else {
            $isNew = false;
        }

        // Генерируем mobile_token
        $token        = bin2hex(random_bytes(32));
        $tokenExpires = date('Y-m-d H:i:s', time() + 365 * 24 * 3600); // 1 год
        DB::connection('production')->table('clients')->where('id', $client->id)->update([
            'mobile_token'            => $token,
            'mobile_token_expires_at' => $tokenExpires,
            'updated_at'              => now(),
        ]);

        // Проверить является ли клиент менеджером
        $phoneSuffix10 = substr(preg_replace('/\D/', '', $client->phone ?? ''), -10);
        $manager = \App\Models\DutyManager::where('is_active', 1)
            ->get()
            ->first(function ($m) use ($phoneSuffix10) {
                $mSuffix = substr(preg_replace('/\D/', '', $m->phone ?? ''), -10);
                return $mSuffix === $phoneSuffix10;
            });
        $managerToken = null;
        if ($manager) {
            if (!$manager->manager_mobile_token) {
                $manager->manager_mobile_token = bin2hex(random_bytes(32));
                $manager->save();
            }
            $managerToken = $manager->manager_mobile_token;
        }

        return response()->json([
            'status'        => 'ok',
            'is_new_client' => $isNew,
            'token'         => $token,
            'manager_token' => $managerToken,
            'manager_name'  => $manager ? $manager->name : null,
            'client'        => [
                'id'    => $client->id,
                'name'  => $client->name,
                'phone' => $phone,
                'email' => $client->email,
            ],
        ]);
    }


    // ══════════════════════════════════════════════════════════════════════════
    //  PROFILE CHANGE (phone & email with confirmation)
    // ══════════════════════════════════════════════════════════════════════════

    /**
     * POST /api/mobile/profile/request-phone-change
     * Auth: required
     * Body: { phone }
     */
    public function requestPhoneChange(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        // Auth check
        $authHeader = $request->header('Authorization');
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['status' => 'error', 'message' => 'Требуется авторизация'], 401);
        }

        $token = trim(substr($authHeader, 7));
        $client = DB::connection('production')->table('clients')
            ->where('mobile_token', $token)
            ->where('mobile_token_expires_at', '>', now())
            ->first();

        if (!$client) {
            return response()->json(['status' => 'error', 'message' => 'Неверный токен'], 401);
        }

        // Normalize phone
        $phone = preg_replace('/\D/', '', $request->input('phone', ''));
        if (strlen($phone) < 10) {
            return response()->json(['status' => 'error', 'message' => 'Неверный номер телефона'], 422);
        }
        if (strlen($phone) == 10) $phone = '7' . $phone;
        if (substr($phone, 0, 1) == '8') $phone = '7' . substr($phone, 1);

        // Check if phone already in use
        $exists = DB::connection('production')->table('clients')
            ->where('id', '!=', $client->id)
            ->where(function ($q) use ($phone) {
                $phoneSuffix = substr($phone, -10);
                $q->where('phone', $phone)
                  ->orWhere('phone', '+' . $phone)
                  ->orWhere('phone', '8' . substr($phone, 1))
                  ->orWhere(DB::raw("RIGHT(REGEXP_REPLACE(phone, '[^0-9]', ''), 10)"), $phoneSuffix);
            })
            ->exists();

        if ($exists) {
            return response()->json(['status' => 'error', 'message' => 'Этот номер уже используется'], 422);
        }

        // Generate 4-digit code
        $code = str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $expiresAt = date('Y-m-d H:i:s', time() + 900); // 15 минут

        // Save to DB
        DB::table('phone_change_codes')->where('client_id', $client->id)->delete();
        DB::table('phone_change_codes')->insert([
            'phone'      => $phone,
            'code'       => $code,
            'client_id'  => $client->id,
            'expires_at' => $expiresAt,
            'used'       => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Send SMS via SMS Aero (PRODUCTION mode)
        $smsService = app(\App\Services\SmsAeroService::class);
        $message = "Ваш код подтверждения Woodstream: {$code}";
        $result = $smsService->send($phone, $message, "SMS Aero", false);
        if (!$result['success']) {
            \Illuminate\Support\Facades\Log::error("SMS send failed: " . ($result['error'] ?? 'Unknown error'));
        }

        // Log for testing
        \Illuminate\Support\Facades\Log::info("Phone change code for {$phone}: {$code}");

        return response()->json(['status' => 'ok']);
    }

    /**
     * POST /api/mobile/profile/confirm-phone-change
     * Auth: required
     * Body: { phone, code }
     */
    public function confirmPhoneChange(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        // Auth check
        $authHeader = $request->header('Authorization');
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['status' => 'error', 'message' => 'Требуется авторизация'], 401);
        }

        $token = trim(substr($authHeader, 7));
        $client = DB::connection('production')->table('clients')
            ->where('mobile_token', $token)
            ->where('mobile_token_expires_at', '>', now())
            ->first();

        if (!$client) {
            return response()->json(['status' => 'error', 'message' => 'Неверный токен'], 401);
        }

        // Normalize phone
        $phone = preg_replace('/\D/', '', $request->input('phone', ''));
        if (strlen($phone) == 10) $phone = '7' . $phone;
        if (substr($phone, 0, 1) == '8') $phone = '7' . substr($phone, 1);

        $code = $request->input('code', '');

        // Verify code
        $record = DB::table('phone_change_codes')
            ->where('client_id', $client->id)
            ->where('phone', $phone)
            ->where('code', $code)
            ->where('used', 0)
            ->where('expires_at', '>', now())
            ->first();

        if (!$record) {
            return response()->json(['status' => 'error', 'message' => 'Неверный код или код истёк'], 422);
        }

        // Update client phone
        DB::connection('production')->table('clients')->where('id', $client->id)->update([
            'phone'      => $phone,
            'updated_at' => now(),
        ]);

        // Mark code as used
        DB::table('phone_change_codes')->where('id', $record->id)->update(['used' => 1]);

        return response()->json([
            'status' => 'ok',
            'phone'  => $phone,
        ]);
    }

    /**
     * POST /api/mobile/profile/request-email-change
     * Auth: required
     * Body: { email }
     */
    public function requestEmailChange(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        // Auth check
        $authHeader = $request->header('Authorization');
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['status' => 'error', 'message' => 'Требуется авторизация'], 401);
        }

        $token = trim(substr($authHeader, 7));
        $client = DB::connection('production')->table('clients')
            ->where('mobile_token', $token)
            ->where('mobile_token_expires_at', '>', now())
            ->first();

        if (!$client) {
            return response()->json(['status' => 'error', 'message' => 'Неверный токен'], 401);
        }

        // Validate email
        $email = $request->input('email', '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['status' => 'error', 'message' => 'Неверный формат email'], 422);
        }

        // Check if email already in use
        $exists = DB::connection('production')->table('clients')
            ->where('id', '!=', $client->id)
            ->where('email', $email)
            ->exists();

        if ($exists) {
            return response()->json(['status' => 'error', 'message' => 'Этот email уже используется'], 422);
        }

        // Generate 6-digit code
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = date('Y-m-d H:i:s', time() + 900); // 15 минут

        // Save to DB
        DB::table('email_change_codes')->where('client_id', $client->id)->delete();
        DB::table('email_change_codes')->insert([
            'email'      => $email,
            'code'       => $code,
            'client_id'  => $client->id,
            'expires_at' => $expiresAt,
            'used'       => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Send email
        try {
            Mail::raw(
                "Ваш код подтверждения смены email в Woodstream: {$code}\n\nДействует 15 минут.",
                function ($message) use ($email) {
                    $message->to($email)
                            ->subject('Подтверждение смены email в Woodstream');
                }
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Email send failed: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Не удалось отправить письмо'], 500);
        }

        // Log for testing
        \Illuminate\Support\Facades\Log::info("Email change code for {$email}: {$code}");

        return response()->json(['status' => 'ok']);
    }

    /**
     * POST /api/mobile/profile/confirm-email-change
     * Auth: required
     * Body: { email, code }
     */
    public function confirmEmailChange(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
    {
        // Auth check
        $authHeader = $request->header('Authorization');
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['status' => 'error', 'message' => 'Требуется авторизация'], 401);
        }

        $token = trim(substr($authHeader, 7));
        $client = DB::connection('production')->table('clients')
            ->where('mobile_token', $token)
            ->where('mobile_token_expires_at', '>', now())
            ->first();

        if (!$client) {
            return response()->json(['status' => 'error', 'message' => 'Неверный токен'], 401);
        }

        $email = $request->input('email', '');
        $code  = $request->input('code', '');

        // Verify code
        $record = DB::table('email_change_codes')
            ->where('client_id', $client->id)
            ->where('email', $email)
            ->where('code', $code)
            ->where('used', 0)
            ->where('expires_at', '>', now())
            ->first();

        if (!$record) {
            return response()->json(['status' => 'error', 'message' => 'Неверный код или код истёк'], 422);
        }

        // Update client email
        DB::connection('production')->table('clients')->where('id', $client->id)->update([
            'email'      => $email,
            'updated_at' => now(),
        ]);

        // Mark code as used
        DB::table('email_change_codes')->where('id', $record->id)->update(['used' => 1]);

        return response()->json([
            'status' => 'ok',
            'email'  => $email,
        ]);
    }
}
