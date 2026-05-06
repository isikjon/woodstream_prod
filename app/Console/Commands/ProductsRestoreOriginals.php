<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;

class ProductsRestoreOriginals extends Command
{
    protected $signature = 'products:restore-originals
                            {articuls* : Артикулы через пробел}
                            {--from= : Папка бэкапа, откуда копировать оригиналы}
                            {--search : Искать файлы по имени рекурсивно внутри --from (если в бэкапе не плоский список)}
                            {--dry-run : Только показать, что будет сделано}';

    protected $description = 'Показать пути оригиналов для товаров и/или скопировать из папки бэкапа в images/uploads/originals/';

    public function handle(): int
    {
        $articuls = $this->argument('articuls');
        $articuls = is_array($articuls) ? $articuls : array_filter(preg_split('/[\s,]+/', (string) $articuls));
        $fromDir = $this->option('from');
        $searchRecursive = $this->option('search');
        $dryRun = $this->option('dry-run');

        if (empty($articuls)) {
            $this->error('Укажите артикулы.');
            return Command::FAILURE;
        }

        $products = OldProduct::whereIn('model', $articuls)->orderBy('id')->get();
        if ($products->isEmpty()) {
            $this->warn('Товары не найдены: ' . implode(', ', $articuls));
            return Command::SUCCESS;
        }

        $allPaths = [];
        $originalsDir = public_path('images/uploads/originals');
        $needDirs = [];

        foreach ($products as $product) {
            $origAvatar = $product->original_avatar;
            $origImages = is_string($product->original_images) ? json_decode($product->original_images, true) : $product->original_images;
            if (!is_array($origImages)) {
                $origImages = [];
            }

            $items = [];
            if (!empty($product->avatar)) {
                $items[] = ['path' => $product->avatar, 'db_original' => $origAvatar, 'label' => 'аватар'];
            }
            $gallery = is_string($product->images) ? json_decode($product->images, true) : $product->images;
            if (is_array($gallery)) {
                foreach ($gallery as $i => $path) {
                    if (!empty($path)) {
                        $items[] = ['path' => $path, 'db_original' => $origImages[$i] ?? null, 'label' => "галерея [{$i}]"];
                    }
                }
            }

            $this->info('--- ' . $product->model . ' | ID ' . $product->id . ' | ' . $product->name . ' ---');

            foreach ($items as $item) {
                $path = $item['path'];
                $path = str_replace('\\', '/', ltrim($path, '/'));
                $filename = basename($path);
                $candidates = [
                    'images/uploads/originals/' . $filename,
                ];
                $dir = dirname($path);
                if ($dir !== '.') {
                    $candidates[] = $dir . '/originals/' . $filename;
                }
                if ($item['db_original']) {
                    array_unshift($candidates, str_replace('\\', '/', ltrim($item['db_original'], '/')));
                }

                $found = null;
                foreach ($candidates as $c) {
                    if (is_file(public_path($c)) || is_file(storage_path('app/public/' . $c))) {
                        $found = $c;
                        break;
                    }
                }

                $this->line('  ' . $item['label'] . ': ' . $path);
                $this->line('    Оригинал ищем: ' . implode(', ', $candidates));
                if ($found) {
                    $this->line('    → ✅ найден: ' . $found);
                } else {
                    $this->line('    → ❌ не найден (положите файл ' . $filename . ' в images/uploads/originals/ или в ' . $dir . '/originals/)');
                    $allPaths[$filename] = true;
                }
            }
            $this->newLine();
        }

        if (empty($allPaths)) {
            $this->info('Все оригиналы уже есть на диске.');
            return Command::SUCCESS;
        }

        $missingNames = array_keys($allPaths);

        if ($fromDir === null || $fromDir === '') {
            $this->info('Чтобы восстановить из папки бэкапа, запустите:');
            $this->line('  php artisan products:restore-originals ' . implode(' ', $articuls) . ' --from=/путь/к/бэкапу');
            $this->line('  Если в бэкапе не плоский список, а вложенные папки — добавьте --search (поиск по имени рекурсивно).');
            $this->newLine();
            $this->info('Нужные имена файлов: ' . implode(', ', $missingNames));
            return Command::SUCCESS;
        }

        $fromDir = rtrim($fromDir, '/\\');
        if (!is_dir($fromDir)) {
            $this->error('Папка не найдена: ' . $fromDir);
            return Command::FAILURE;
        }

        if (!is_dir($originalsDir)) {
            $needDirs[] = $originalsDir;
            if (!$dryRun) {
                mkdir($originalsDir, 0755, true);
            }
        }

        $copied = 0;
        $skipped = 0;

        foreach ($missingNames as $filename) {
            $src = $fromDir . DIRECTORY_SEPARATOR . $filename;

            if (!is_file($src) && $searchRecursive) {
                $src = $this->findFileRecursive($fromDir, $filename);
            }

            if (!is_file($src)) {
                $this->line('  пропуск: ' . $filename . ($searchRecursive ? ' (не найден в бэкапе)' : ' (нет в папке --from)'));
                $skipped++;
                continue;
            }

            $dst = $originalsDir . DIRECTORY_SEPARATOR . $filename;

            if ($dryRun) {
                $this->line('  было бы: ' . $filename . ' ← ' . str_replace($fromDir . DIRECTORY_SEPARATOR, '', $src));
                $copied++;
                continue;
            }

            if (@copy($src, $dst)) {
                $this->line('  скопировано: ' . $filename);
                $copied++;
            } else {
                $this->warn('  ошибка копирования: ' . $filename);
            }
        }

        $this->newLine();
        $this->info('Скопировано: ' . $copied . ', пропущено (нет в папке): ' . $skipped);
        if ($copied > 0 && !$dryRun) {
            $this->info('Дальше переложите ватермарк с оригиналов: php artisan watermark:apply-all --products --from-originals --product=ID --yes');
            $ids = $products->pluck('id')->toArray();
            $this->line('  ID этих товаров: ' . implode(', ', $ids));
        }

        return Command::SUCCESS;
    }

    /**
     * Рекурсивно ищет в каталоге файл с заданным именем. Возвращает полный путь или null.
     */
    protected function findFileRecursive(string $dir, string $filename): ?string
    {
        if (!is_dir($dir)) {
            return null;
        }
        try {
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS | \RecursiveDirectoryIterator::FOLLOW_SYMLINKS),
                \RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($it as $file) {
                if ($file->isFile() && $file->getFilename() === $filename) {
                    return $file->getPathname();
                }
            }
        } catch (\Throwable $e) {
            $this->warn('  ошибка поиска ' . $filename . ': ' . $e->getMessage());
        }
        return null;
    }
}
