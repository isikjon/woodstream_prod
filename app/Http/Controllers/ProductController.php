<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\OldProduct;
use App\Services\ProductViewTracker;

class ProductController extends Controller
{
    private function calculateSimilarProducts($product, array $nameWords, array $productCategoryIds)
    {
        $candidates = OldProduct::where('online', 1)
            ->where('products.id', '!=', $product->id)
            ->whereNotIn('availability', [5, 9])
            ->where(function($q) use ($nameWords, $productCategoryIds) {
                if (!empty($productCategoryIds)) {
                    $q->whereHas('categories', function($query) use ($productCategoryIds) {
                        $query->whereIn('categories.id', $productCategoryIds);
                    });
                }
                $q->orWhere(function($subQ) use ($nameWords) {
                    foreach ($nameWords as $word) {
                        $subQ->orWhere('name', 'LIKE', "%{$word}%");
                    }
                });
            })
            ->limit(100)
            ->get();

        $scoredProducts = $candidates->map(function($candidate) use ($nameWords, $productCategoryIds) {
            $score = 0;
            $candidateName = mb_strtolower($candidate->name);

            $candidateCategoryIds = $candidate->categories->pluck('id')->toArray();
            $commonCategories = array_intersect($productCategoryIds, $candidateCategoryIds);
            $score += count($commonCategories) * 150;

            foreach ($nameWords as $word) {
                if (mb_strpos($candidateName, $word) !== false) {
                    $score += 100;
                }
            }

            $candidateWords = preg_split('/[\s\/\-,]+/u', $candidateName);
            $candidateWords = array_filter($candidateWords, function($w) {
                return mb_strlen($w) > 2;
            });

            $exactMatches = count(array_intersect($nameWords, $candidateWords));
            $score += $exactMatches * 50;

            similar_text(implode(' ', $nameWords), implode(' ', $candidateWords), $percent);
            $score += $percent;

            return [
                'product' => $candidate,
                'score' => $score,
                'matched_words' => $exactMatches,
                'common_categories' => count($commonCategories)
            ];
        });

        $grouped = $scoredProducts->groupBy('score');
        $topScored = collect();

        foreach ($grouped->sortKeysDesc() as $score => $items) {
            $shuffled = $items->shuffle();
            foreach ($shuffled as $item) {
                if ($topScored->count() >= 8) break 2;
                $topScored->push($item);
            }
        }

        $similarProducts = $topScored->pluck('product');

        if ($similarProducts->count() < 8) {
            $limit = 8 - $similarProducts->count();
            $excludeIds = $similarProducts->pluck('id')->push($product->id)->toArray();

            $moreProducts = OldProduct::where('online', 1)
                ->whereNotIn('products.id', $excludeIds)
                ->whereNotIn('availability', [5, 9])
                ->inRandomOrder()
                ->limit($limit)
                ->get();

            $similarProducts = $similarProducts->concat($moreProducts);
        }

        return $similarProducts;
    }

    private function getSimilarProducts($product, array $nameWords, array $productCategoryIds)
    {
        try {
            return cache()->remember('similar_products_' . $product->id, 3600, function() use ($product, $nameWords, $productCategoryIds) {
                return $this->calculateSimilarProducts($product, $nameWords, $productCategoryIds);
            });
        } catch (\Exception $e) {
            \Log::warning('[PRODUCT:SHOW] Кеш недоступен, считаем без кеша', [
                'product_id' => $product->id,
                'error' => $e->getMessage(),
            ]);
            return $this->calculateSimilarProducts($product, $nameWords, $productCategoryIds);
        }
    }

    public function show($id, $slug = null)
    {
        app()->instance('image_context', 'product');
        try {
            $product = OldProduct::where('id', $id)
                ->where('online', 1)
                ->with(['categories', 'city', 'country', 'styles', 'materials', 'bookingManager'])
                ->firstOrFail();

            $productSlug = $product->slug ?: \Str::slug($product->name);
            if ($slug !== $productSlug) {
                return redirect()->route('product.show', ['id' => $product->id, 'slug' => $productSlug], 301);
            }

            // Записываем просмотр (ошибка трекинга не ломает страницу — guard внутри сервиса)
            app(ProductViewTracker::class)->record((int) $product->id);

            $stopWords = ['в', 'из', 'для', 'с', 'на', 'и', 'или', 'по', 'к', 'о', 'от', 'до', 'за', 'со', 'штуки', 'штук', 'комплект', 'пара', 'набор'];

            $nameWords = preg_split('/[\s\/\-,]+/u', mb_strtolower($product->name));
            $nameWords = array_filter($nameWords, function($word) use ($stopWords) {
                return mb_strlen($word) > 2 && !in_array($word, $stopWords) && !is_numeric($word);
            });
            $nameWords = array_values($nameWords);

            \Log::info('=== SIMILAR PRODUCTS LOGIC START ===', [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'name_keywords' => $nameWords,
                'product_price' => $product->price
            ]);

            // Получаем ID категорий текущего товара для улучшения похожих товаров
            $productCategoryIds = $product->categories->pluck('id')->toArray();

            $similarProducts = $this->getSimilarProducts($product, $nameWords, $productCategoryIds);

            $weeklyProductsQuery = OldProduct::where('products.id', '!=', $product->id)
                ->where('availability', '!=', 9)
                ->where('online', 1);

            $weeklyProductsQuery->orderByRaw('CASE WHEN manual_priority IS NOT NULL THEN 0 ELSE 1 END')
                ->orderBy('manual_priority', 'desc');

            $weeklyProducts = $weeklyProductsQuery->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->limit(24)
                ->get();

            return view('products.show', compact('product', 'similarProducts', 'weeklyProducts'));
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404, 'Товар не найден');
        } catch (\Exception $e) {
            \Log::error('[PRODUCT:SHOW] Ошибка при отображении товара', [
                'id' => $id ?? null,
                'slug' => $slug ?? null,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            abort(500, $e->getMessage());
        }
    }
}
