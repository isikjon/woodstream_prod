<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;
use App\Models\Review;
use App\Services\WatermarkService;

class WatermarkApplyAll extends Command
{
    protected $signature = 'watermark:apply-all 
                            {--check : Только подсчёт, без наложения}
                            {--products : Только товары}
                            {--reviews : Только отзывы}
                            {--from-originals : Накладывать с оригиналов (перезатирает старый ватермарк)}
                            {--reviews-date= : Только отзывы за одну дату (Y-m-d), напр. 2018-07-18}
                            {--product= : Обработать только конкретный товар по ID}
                            {--batch=100 : Размер пакета}
                            {--offset=0 : Пропустить первые N товаров (для параллельных воркеров)}
                            {--limit=0 : Обработать только N товаров (0 = все)}
                            {--worker= : ID воркера для логирования}
                            {--yes : Без запроса подтверждения (для пакетного запуска)}
                            {--show-skip-reason : Показывать причину пропуска (куда искали оригинал)}
                            {--page= : Обработать только страницу N (как в админке: сортировка id desc, 50 на страницу)}
                            {--per-page=50 : Товаров на страницу (для --page)}';

    protected $description = 'Наложить новый водяной знак на все фото товаров и отзывов';

    protected WatermarkService $watermarkService;

    protected int $processed = 0;
    protected int $skipped = 0;
    protected int $failed = 0;

    public function __construct(WatermarkService $watermarkService)
    {
        parent::__construct();
        $this->watermarkService = $watermarkService;
    }

    public function handle()
    {
        if (!$this->watermarkService->isConfigured()) {
            $this->error('Водяной знак не найден! Запустите: php artisan watermark:check');
            return Command::FAILURE;
        }

        $fromOriginals = $this->option('from-originals');
        $checkOnly = $this->option('check');
        $singleProductId = $this->option('product');

        // === Режим одного товара ===
        if ($singleProductId) {
            return $this->processSingleProduct((int) $singleProductId, $fromOriginals, $checkOnly, $this->option('yes'));
        }

        // === Режим "страница из админки" ===
        $pageOption = $this->option('page');
        if ($pageOption !== null && $pageOption !== '') {
            $page = (int) $pageOption;
            $perPage = (int) $this->option('per-page') ?: 50;
            if ($page < 1) {
                $this->error('--page должен быть >= 1');
                return Command::FAILURE;
            }
            return $this->processProductsByPage($page, $perPage, $fromOriginals, $checkOnly);
        }

        // === Массовый режим ===
        $this->watermarkService->setMassMode(true);

        $this->info('=== МАССОВОЕ НАЛОЖЕНИЕ ВОДЯНОГО ЗНАКА ===');
        $this->info('Watermark: ' . $this->watermarkService->getWatermarkPath());
        $this->info("Scale: {$this->watermarkService->getScale()}, Opacity: {$this->watermarkService->getOpacity()}%");
        $this->newLine();

        $doProducts = !$this->option('reviews');
        $doReviews = !$this->option('products');

        if ($checkOnly) {
            $this->warn('Режим проверки — изменений не будет');
            $this->newLine();
        }

        if ($fromOriginals) {
            $this->info('Режим: наложение С ОРИГИНАЛОВ (старый ватермарк будет заменён)');
        } else {
            $this->info('Режим: наложение поверх текущих изображений');
        }
        $this->newLine();

        $startTime = microtime(true);

        if ($doProducts) {
            $this->processProducts($fromOriginals, $checkOnly);
        }

        if ($doReviews) {
            $this->processReviews($fromOriginals, $checkOnly, $this->option('reviews-date'));
        }

        $elapsed = round((microtime(true) - $startTime) / 60, 1);

        $this->newLine();
        $this->info('=== ИТОГО ===');
        $this->info("Обработано: {$this->processed}");
        $this->info("Пропущено (файл не найден): {$this->skipped}");
        if ($this->failed > 0) {
            $this->warn("Ошибки: {$this->failed}");
        }
        $this->info("Время: {$elapsed} мин.");
        $this->info('✅ Готово!');

        // Очищаем кэш водяных знаков
        $this->watermarkService->clearCache();

        return Command::SUCCESS;
    }

    /**
     * Обработать один конкретный товар (для тестирования настроек ватермарка).
     * @param bool $autoYes При true — без запроса подтверждения (для пакетного запуска)
     */
    protected function processSingleProduct(int $productId, bool $fromOriginals, bool $checkOnly, bool $autoYes = false): int
    {
        $product = OldProduct::find($productId);
        if (!$product) {
            $this->error("Товар #{$productId} не найден!");
            return Command::FAILURE;
        }

        if (!$autoYes) {
            $this->info("=== ТЕСТ ВОДЯНОГО ЗНАКА: Товар #{$productId} ===");
            $this->info("Название: {$product->name}");
            $this->info("Watermark: {$this->watermarkService->getWatermarkPath()}");
            $this->info("Scale: {$this->watermarkService->getScale()}, Opacity: {$this->watermarkService->getOpacity()}%");
            $this->newLine();

            if ($fromOriginals) {
                $this->info('Режим: С ОРИГИНАЛОВ (старый ватермарк будет заменён новым)');
            } else {
                $this->warn('⚠ Режим: поверх текущих изображений (ватермарк наложится повторно!)');
                $this->warn('  Используйте --from-originals чтобы заменить старый ватермарк на новый');
            }
            $this->newLine();

            // Показываем информацию о файлах
            $this->info('--- Аватар ---');
            if (!empty($product->avatar)) {
                $avatarPath = $this->resolveFilePath($product->avatar);
                $this->info("  Путь: {$product->avatar}");
                $this->info("  Файл: " . ($avatarPath ? '✅ найден' : '❌ не найден'));
                if ($fromOriginals) {
                    $origPath = null;
                    if (!empty($product->original_avatar)) {
                        $origPath = $this->resolveFilePath($product->original_avatar);
                        $this->info("  Оригинал (поле): {$product->original_avatar} — " . ($origPath ? '✅ найден' : '❌ не найден'));
                    }
                    if (!$origPath) {
                        $derived = $this->deriveOriginalPath($product->avatar);
                        if ($derived) {
                            $derivedResolved = $this->resolveFilePath($derived);
                            $this->info("  Оригинал (вычислен): {$derived} — " . ($derivedResolved ? '✅ найден' : '❌ не найден'));
                        } else {
                            $this->warn('  Оригинал: не удалось вычислить');
                        }
                    }
                }
            } else {
                $this->info('  Аватар не задан');
            }

            $images = is_string($product->images) ? json_decode($product->images, true) : $product->images;
            $origImages = [];
            if ($fromOriginals) {
                $origImages = is_string($product->original_images) ? json_decode($product->original_images, true) : $product->original_images;
                if (!is_array($origImages)) {
                    $origImages = [];
                }
            }

            $this->newLine();
            $this->info('--- Галерея ---');
            if (is_array($images) && count($images) > 0) {
                foreach ($images as $i => $img) {
                    $imgPath = $this->resolveFilePath($img);
                    $status = $imgPath ? '✅' : '❌';
                    $this->info("  [{$i}] {$img} — {$status}");
                    if ($fromOriginals && isset($origImages[$i])) {
                        $origPath = $this->resolveFilePath($origImages[$i]);
                        $origStatus = $origPath ? '✅' : '❌';
                        $this->info("       оригинал: {$origImages[$i]} — {$origStatus}");
                    }
                }
            } else {
                $this->info('  Нет изображений в галерее');
            }

            $this->newLine();
        }

        if ($checkOnly) {
            if (!$autoYes) {
                $this->warn('Режим проверки — изменений не было');
            }
            return Command::SUCCESS;
        }

        if (!$autoYes && !$this->confirm('Применить ватермарк к этому товару?')) {
            $this->info('Отменено.');
            return Command::SUCCESS;
        }

        // Применяем
        $this->processProductAvatar($product, $fromOriginals);
        $this->processProductGallery($product, $fromOriginals);

        if (!$autoYes) {
            $this->newLine();
            $this->info("=== РЕЗУЛЬТАТ ===");
            $this->info("Обработано: {$this->processed}");
            $this->info("Пропущено: {$this->skipped}");
            if ($this->failed > 0) {
                $this->warn("Ошибки: {$this->failed}");
            }

            if ($this->processed > 0) {
                $this->newLine();
                $this->info('✅ Ватермарк применён! Проверьте товар на сайте:');
                $baseUrl = config('app.url', 'https://woodstream.online');
                $this->info("   {$baseUrl}/products/{$product->slug}");
            }
        } else {
            $this->line("Товар #{$productId} ({$product->name}): обработано {$this->processed}, пропущено {$this->skipped}");
        }

        $this->watermarkService->clearCache();
        return Command::SUCCESS;
    }

    /**
     * Обработать товары только с выбранной страницы списка (как в админке: id desc, per_page).
     */
    protected function processProductsByPage(int $page, int $perPage, bool $fromOriginals, bool $checkOnly): int
    {
        $this->watermarkService->setMassMode(true);

        $totalAll = OldProduct::count();
        $ids = OldProduct::orderBy('id', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->pluck('id')
            ->toArray();

        $this->info('=== ВОДЯНОЙ ЗНАК: СТРАНИЦА ' . $page . ' ===');
        $this->info("Всего товаров в каталоге: {$totalAll}");
        $this->info("Страница {$page}: товары с " . (($page - 1) * $perPage + 1) . ' по ' . min($page * $perPage, $totalAll) . ' (ID: ' . implode(', ', $ids) . ')');
        $this->info('Watermark: ' . $this->watermarkService->getWatermarkPath());
        $this->info("Scale: {$this->watermarkService->getScale()}, Opacity: {$this->watermarkService->getOpacity()}%");
        if ($fromOriginals) {
            $this->info('Режим: С ОРИГИНАЛОВ');
        } else {
            $this->warn('Режим: поверх текущих изображений');
        }
        $this->newLine();

        if ($checkOnly) {
            $this->warn('Режим проверки — изменений не будет');
            return Command::SUCCESS;
        }

        $bar = $this->output->createProgressBar(count($ids));
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% | %message%');
        $bar->setMessage('Начинаем...');
        $bar->start();

        foreach ($ids as $id) {
            $product = OldProduct::find($id);
            if ($product) {
                $bar->setMessage("Товар #{$id} {$product->name}");
                $this->processProductAvatar($product, $fromOriginals);
                $this->processProductGallery($product, $fromOriginals);
            }
            $bar->advance();
        }

        $bar->setMessage('Готово!');
        $bar->finish();
        $this->newLine(2);

        $this->info('=== ИТОГО ПО СТРАНИЦЕ ===');
        $this->info("Обработано: {$this->processed}");
        $this->info("Пропущено: {$this->skipped}");
        if ($this->failed > 0) {
            $this->warn("Ошибки: {$this->failed}");
        }
        $this->watermarkService->clearCache();
        return Command::SUCCESS;
    }

    protected function processProducts(bool $fromOriginals, bool $checkOnly): void
    {
        $workerTag = $this->option('worker') ? "[W{$this->option('worker')}] " : '';
        $this->info($workerTag . '--- ТОВАРЫ ---');

        $batch = (int) $this->option('batch');
        $offset = (int) $this->option('offset');
        $limit = (int) $this->option('limit');

        $baseQuery = OldProduct::where(function ($q) {
            $q->whereNotNull('avatar')->orWhereNotNull('images');
        })->orderBy('id');

        $totalAll = (clone $baseQuery)->count();
        $this->info($workerTag . "Всего товаров с изображениями: {$totalAll}");

        if ($checkOnly) {
            $avatarCount = OldProduct::whereNotNull('avatar')->where('avatar', '!=', '')->count();
            $withGallery = OldProduct::whereNotNull('images')->where('images', '!=', '[]')->where('images', '!=', '')->count();

            if ($fromOriginals) {
                $withOriginalAvatar = OldProduct::whereNotNull('original_avatar')->where('original_avatar', '!=', '')->count();
                $withOriginalImages = OldProduct::whereNotNull('original_images')->where('original_images', '!=', '[]')->where('original_images', '!=', '')->count();
                $this->info("  С аватаром: {$avatarCount} (оригиналы: {$withOriginalAvatar})");
                $this->info("  С галереей: {$withGallery} (оригиналы: {$withOriginalImages})");
            } else {
                $this->info("  С аватаром: {$avatarCount}");
                $this->info("  С галереей: {$withGallery}");
            }
            $this->newLine();
            return;
        }

        if ($offset > 0) {
            $baseQuery->skip($offset);
        }
        if ($limit > 0) {
            $baseQuery->take($limit);
        }

        $ids = $baseQuery->pluck('id')->toArray();
        $totalToProcess = count($ids);

        if ($offset > 0 || $limit > 0) {
            $this->info($workerTag . "Диапазон: offset={$offset}, limit={$limit} => {$totalToProcess} товаров");
        }

        $bar = $this->output->createProgressBar($totalToProcess);
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% | %message%');
        $bar->setMessage($workerTag . 'Начинаем...');
        $bar->start();

        foreach (array_chunk($ids, $batch) as $chunkIds) {
            $products = OldProduct::whereIn('id', $chunkIds)->get();
            foreach ($products as $product) {
                $bar->setMessage($workerTag . "Товар #{$product->id}");

                $this->processProductAvatar($product, $fromOriginals);
                $this->processProductGallery($product, $fromOriginals);

                $bar->advance();
            }

            gc_collect_cycles();
        }

        $bar->setMessage($workerTag . 'Готово!');
        $bar->finish();
        $this->newLine(2);
    }

    protected function processProductAvatar(OldProduct $product, bool $fromOriginals): void
    {
        if (empty($product->avatar)) {
            return;
        }

        $verbose = $this->option('show-skip-reason');

        if ($fromOriginals) {
            $targetPath = $this->resolveFilePath($product->avatar);
            $originalPath = $this->resolveOriginalPath($product->avatar, $product->original_avatar ?? null);

            if ($originalPath && $targetPath) {
                @copy($originalPath, $targetPath);
                $this->applyWatermark($targetPath);
            } else {
                $this->skipped++;
                if ($verbose) {
                    $candidates = $this->getOriginalPathCandidates($product->avatar, $product->original_avatar ?? null);
                    $this->line('  пропуск аватар: оригинал не найден. Проверены: ' . implode(', ', $candidates));
                }
            }
        } else {
            $targetPath = $this->resolveFilePath($product->avatar);
            if ($targetPath) {
                $this->applyWatermark($targetPath);
            } else {
                $this->skipped++;
            }
        }
    }

    protected function processProductGallery(OldProduct $product, bool $fromOriginals): void
    {
        $images = is_string($product->images) ? json_decode($product->images, true) : $product->images;
        if (!is_array($images) || empty($images)) {
            return;
        }

        $originals = [];
        if ($fromOriginals) {
            $originals = is_string($product->original_images) ? json_decode($product->original_images, true) : $product->original_images;
            if (!is_array($originals)) {
                $originals = [];
            }
        }

        foreach ($images as $index => $imagePath) {
            if (empty($imagePath)) {
                continue;
            }

            if ($fromOriginals) {
                $targetPath = $this->resolveFilePath($imagePath);
                $dbOriginal = $originals[$index] ?? null;
                $originalPath = $this->resolveOriginalPath($imagePath, $dbOriginal);

                if ($originalPath && $targetPath) {
                    @copy($originalPath, $targetPath);
                    $this->applyWatermark($targetPath);
                } else {
                    $this->skipped++;
                    if ($this->option('show-skip-reason')) {
                        $candidates = $this->getOriginalPathCandidates($imagePath, $dbOriginal);
                        $this->line('  пропуск галерея [' . $index . ']: оригинал не найден. Проверены: ' . implode(', ', $candidates));
                    }
                }
            } else {
                $targetPath = $this->resolveFilePath($imagePath);
                if ($targetPath) {
                    $this->applyWatermark($targetPath);
                } else {
                    $this->skipped++;
                }
            }
        }
    }

    protected function processReviews(bool $fromOriginals, bool $checkOnly, ?string $reviewsDate = null): void
    {
        $this->info('--- ОТЗЫВЫ ---');

        $query = Review::withoutGlobalScopes()
            ->where('type', 'feedback')
            ->whereNotNull('image')
            ->where('image', '!=', '');

        if ($reviewsDate !== null && $reviewsDate !== '') {
            $dayStart = \Carbon\Carbon::parse($reviewsDate)->startOfDay();
            $dayEnd = $dayStart->copy()->endOfDay();
            $query->whereBetween('created_at', [$dayStart, $dayEnd]);
            $this->info("Фильтр по дате: только {$reviewsDate}");
        }

        $totalReviews = $query->count();
        $this->info("Всего отзывов с изображениями: {$totalReviews}");

        if ($checkOnly) {
            $this->newLine();
            return;
        }

        if ($totalReviews === 0) {
            $this->info('Нет отзывов с изображениями');
            $this->newLine();
            return;
        }

        if ($fromOriginals) {
            $originalsDir = public_path('images/content/reviews/originals');
            if (!is_dir($originalsDir)) {
                mkdir($originalsDir, 0755, true);
                $this->info("Создан каталог для оригиналов: {$originalsDir}");
            }
            $this->warn("Оригиналы (фото без ватермарка) ищем в: {$originalsDir}");
            $this->warn('Имена файлов — как в CSV (колонка originals_path), только имя: P4E4fWDqVA6.jpg и т.д.');
            $this->newLine();
        }

        $bar = $this->output->createProgressBar($totalReviews);
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% | %message%');
        $bar->setMessage('Начинаем...');
        $bar->start();

        $batch = (int) $this->option('batch');

        $query = Review::withoutGlobalScopes()
            ->where('type', 'feedback')
            ->whereNotNull('image')
            ->where('image', '!=', '');
        if ($reviewsDate !== null && $reviewsDate !== '') {
            $dayStart = \Carbon\Carbon::parse($reviewsDate)->startOfDay();
            $dayEnd = $dayStart->copy()->endOfDay();
            $query->whereBetween('created_at', [$dayStart, $dayEnd]);
        }
        $query->chunk($batch, function ($reviews) use ($bar, $fromOriginals) {
                foreach ($reviews as $review) {
                    $bar->setMessage("Отзыв #{$review->id}");

                    $targetPath = $this->resolveReviewImagePath($review);

                    if ($targetPath) {
                        if ($fromOriginals) {
                            $originalPath = $this->deriveReviewOriginalPath($targetPath);
                            if ($originalPath !== null) {
                                @copy($originalPath, $targetPath);
                                $this->applyWatermark($targetPath);
                            } else {
                                $this->skipped++;
                            }
                        } else {
                            $this->applyWatermark($targetPath);
                        }
                    } else {
                        $this->skipped++;
                    }

                    $bar->advance();
                }

                // Освобождаем память между пакетами
                gc_collect_cycles();
            });

        $bar->setMessage('Готово!');
        $bar->finish();
        $this->newLine(2);
    }

    /**
     * Путь к оригиналу фото отзыва. Проверяет:
     * 1) папку originals рядом с файлом (например .../aOTZbIVbI/originals/name.jpg);
     * 2) общий каталог public/images/content/reviews/originals/name.jpg.
     * Возвращает путь к существующему файлу или null.
     */
    protected function deriveReviewOriginalPath(string $currentFullPath): ?string
    {
        $name = basename($currentFullPath);
        $candidates = [
            dirname($currentFullPath) . \DIRECTORY_SEPARATOR . 'originals' . \DIRECTORY_SEPARATOR . $name,
            public_path('images/content/reviews/originals/' . $name),
        ];
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return null;
    }

    protected function resolveReviewImagePath(Review $review): ?string
    {
        $imagePath = $review->image;
        if (empty($imagePath)) {
            return null;
        }

        // Убираем http URL — если только на внешнем хосте, пропускаем
        if (str_starts_with($imagePath, 'http')) {
            $path = ltrim(parse_url($imagePath, PHP_URL_PATH) ?? '', '/');
            if (empty($path)) {
                return null;
            }
            $imagePath = $path;
        }

        $imagePath = str_replace('\\', '/', $imagePath);
        $imagePath = ltrim($imagePath, '/');

        // Пробуем различные варианты путей
        $candidates = [
            $imagePath,
            str_replace('images/content/uploads/', 'images/uploads/', $imagePath),
            str_replace('images/content/img/', 'img/', $imagePath),
            str_replace('images/content/', 'images/', $imagePath),
        ];

        // Если только имя файла — пробуем типичные каталоги
        if (!str_contains($imagePath, '/')) {
            $candidates[] = 'img/' . $imagePath;
            $candidates[] = 'images/uploads/' . $imagePath;
            $candidates[] = 'images/content/reviews/' . $imagePath;
        }

        foreach (array_unique($candidates) as $candidate) {
            $fullPath = public_path($candidate);
            if (file_exists($fullPath)) {
                return $fullPath;
            }
        }

        return null;
    }

    /**
     * Вычисляет пути-кандидаты для оригинала (относительные). Проверяются по порядку.
     * 1) путь из БД (original_avatar / original_images)
     * 2) images/uploads/originals/<имя_файла>
     * 3) рядом с файлом: <каталог_файла>/originals/<имя_файла>
     */
    protected function getOriginalPathCandidates(?string $imagePath, ?string $dbOriginalPath = null): array
    {
        $candidates = [];
        if ($dbOriginalPath) {
            $candidates[] = str_replace('\\', '/', ltrim($dbOriginalPath, '/'));
        }
        if ($imagePath) {
            $path = str_replace('\\', '/', ltrim($imagePath, '/'));
            $filename = basename($path);
            $candidates[] = 'images/uploads/originals/' . $filename;
            $dir = dirname($path);
            if ($dir !== '.') {
                $candidates[] = $dir . '/originals/' . $filename;
            }
        }
        return array_unique(array_filter($candidates));
    }

    /**
     * Находит первый существующий оригинал среди кандидатов. Возвращает полный путь или null.
     */
    protected function resolveOriginalPath(?string $imagePath, ?string $dbOriginalPath = null): ?string
    {
        foreach ($this->getOriginalPathCandidates($imagePath, $dbOriginalPath) as $candidate) {
            $full = public_path($candidate);
            if (is_file($full)) {
                return $full;
            }
            $full = storage_path('app/public/' . $candidate);
            if (is_file($full)) {
                return $full;
            }
        }
        return null;
    }

    /**
     * Вычисляет путь к оригиналу: images/uploads/file.jpg → images/uploads/originals/file.jpg
     * @deprecated Используйте resolveOriginalPath / getOriginalPathCandidates
     */
    protected function deriveOriginalPath(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        $path = str_replace('\\', '/', ltrim($path, '/'));

        if (str_contains($path, 'images/uploads/originals/')) {
            return $path;
        }

        if (str_contains($path, 'images/uploads/')) {
            return str_replace('images/uploads/', 'images/uploads/originals/', $path);
        }

        $filename = basename($path);
        return 'images/uploads/originals/' . $filename;
    }

    protected function resolveFilePath(?string $imagePath): ?string
    {
        if (empty($imagePath) || str_starts_with($imagePath, 'http')) {
            return null;
        }

        $normalized = str_replace('\\', '/', $imagePath);
        $normalized = ltrim($normalized, '/');

        $fullPath = public_path($normalized);
        if (file_exists($fullPath)) {
            return $fullPath;
        }

        $fullPath = storage_path('app/public/' . $normalized);
        if (file_exists($fullPath)) {
            return $fullPath;
        }

        return null;
    }

    protected function applyWatermark(string $path): void
    {
        try {
            if ($this->watermarkService->applyWatermark($path)) {
                $this->processed++;
            } else {
                $this->failed++;
            }
        } catch (\Exception $e) {
            $this->failed++;
            \Log::error('[WATERMARK:MASS] Ошибка: ' . $e->getMessage(), [
                'path' => $path,
            ]);
        }
    }
}
