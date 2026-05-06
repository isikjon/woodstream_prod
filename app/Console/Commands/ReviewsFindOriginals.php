<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Review;

/**
 * Для отзывов за дату: показывает текущий путь к каждому фото
 * и ищет на диске другие файлы с тем же именем (возможные оригиналы/бэкапы).
 * Можно указать путь к old.woodstream.online и скопировать найденное в originals.
 */
class ReviewsFindOriginals extends Command
{
    protected $signature = 'reviews:find-originals {--date=2018-07-18} {--search=} {--path=} {--copy-found}';

    protected $description = 'Найти пути к фото отзывов и другие вхождения (в т.ч. на old.woodstream), при необходимости скопировать в originals';

    public function handle(): int
    {
        $dateOpt = $this->option('date') ?? '2018-07-18';
        $searchDirs = $this->option('search');
        $externalPaths = $this->option('path');
        $copyFound = $this->option('copy-found');

        $dayStart = \Carbon\Carbon::parse($dateOpt)->startOfDay();
        $dayEnd = $dayStart->copy()->endOfDay();

        $reviews = Review::withoutGlobalScopes()
            ->where('type', 'feedback')
            ->whereNotNull('image')
            ->where('image', '!=', '')
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->orderBy('id')
            ->get(['id', 'image', 'created_at']);

        $this->info("Отзывов за {$dateOpt}: " . $reviews->count());

        $baseDirs = [public_path()];
        if ($searchDirs) {
            $baseDirs = array_map(fn ($d) => public_path(trim($d)), explode(',', $searchDirs));
        }
        $externalDirs = [];
        if ($externalPaths !== null && $externalPaths !== '') {
            foreach (explode(',', $externalPaths) as $p) {
                $p = trim($p);
                if ($p !== '' && is_dir($p)) {
                    $externalDirs[] = $p;
                } elseif ($p !== '') {
                    $this->warn("Каталог не найден или не читается: {$p}");
                }
            }
        }
        if ($externalDirs !== []) {
            $this->info('Доп. поиск (old/бэкап): ' . implode(', ', $externalDirs));
        }
        if ($copyFound && $externalDirs !== []) {
            $originalsDir = public_path('images/content/reviews/originals');
            if (!is_dir($originalsDir)) {
                mkdir($originalsDir, 0755, true);
            }
            $this->warn("Режим копирования: найденные в доп. путях → {$originalsDir}");
        }
        $this->newLine();

        $resolver = $this->makePathResolver();
        $foundAny = false;
        $copied = 0;

        foreach ($reviews as $review) {
            $resolved = $resolver($review);
            $name = $resolved ? basename($resolved) : null;
            if (!$resolved || !$name) {
                $this->line("ID {$review->id}: файл не найден (БД: " . \Str::limit($review->image, 50) . ")");
                continue;
            }

            $allPaths = $this->findFilesByName($baseDirs, $name);
            $inExternal = $externalDirs !== [] ? $this->findFilesByName($externalDirs, $name) : [];

            $this->line("ID {$review->id} | <comment>{$name}</comment>");
            $this->line("  текущий: {$resolved}");

            foreach ($allPaths as $path) {
                $rel = str_replace(public_path() . \DIRECTORY_SEPARATOR, '', $path);
                if ($rel !== $resolved && count($allPaths) > 1) {
                    $foundAny = true;
                    $this->line("  ещё (public): {$rel}");
                }
            }
            foreach ($inExternal as $path) {
                $foundAny = true;
                $this->line("  <info>найдено на old/бэкап: {$path}</info>");
                if ($copyFound) {
                    $dest = public_path('images/content/reviews/originals/' . $name);
                    if (@copy($path, $dest)) {
                        $this->line("  → скопировано в originals");
                        $copied++;
                    } else {
                        $this->line("  → <error>ошибка копирования</error>");
                    }
                }
            }
            if ($inExternal === [] && $allPaths === []) {
                $this->line("  <comment>нигде не найден</comment>");
            }
            $this->newLine();
        }

        if ($foundAny) {
            $this->info('Выше: «найдено на old/бэкап» — возможные оригиналы без двойного ватермарка.');
        }
        if ($copied > 0) {
            $this->info("Скопировано в originals: {$copied}. Запустите: php artisan watermark:apply-all --reviews --from-originals --reviews-date={$dateOpt}");
        } elseif ($externalDirs === []) {
            $this->comment('Укажите --path=/путь/к/old.woodstream.online/public чтобы искать там (и при необходимости --copy-found).');
        }

        return Command::SUCCESS;
    }

    private function makePathResolver(): callable
    {
        return function (Review $review): ?string {
            $imagePath = $review->image;
            if (empty($imagePath)) {
                return null;
            }
            if (str_starts_with($imagePath, 'http')) {
                $path = ltrim(parse_url($imagePath, PHP_URL_PATH) ?? '', '/');
                $imagePath = $path ?: $imagePath;
            }
            $imagePath = str_replace('\\', '/', ltrim($imagePath, '/'));
            $candidates = [
                $imagePath,
                str_replace('images/content/uploads/', 'images/uploads/', $imagePath),
                str_replace('images/content/img/', 'img/', $imagePath),
                str_replace('images/content/', 'images/', $imagePath),
            ];
            if (!str_contains($imagePath, '/')) {
                $candidates[] = 'img/' . $imagePath;
                $candidates[] = 'images/uploads/' . $imagePath;
                $candidates[] = 'images/content/reviews/' . $imagePath;
            }
            foreach (array_unique($candidates) as $candidate) {
                $full = public_path($candidate);
                if (file_exists($full)) {
                    return $candidate;
                }
            }
            return null;
        };
    }

    /**
     * Найти все файлы с именем $filename в переданных каталогах (рекурсивно).
     * @return string[] полные пути
     */
    private function findFilesByName(array $baseDirs, string $filename): array
    {
        $results = [];
        foreach ($baseDirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS | \RecursiveDirectoryIterator::FOLLOW_SYMLINKS),
                \RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($it as $file) {
                if ($file->isFile() && $file->getFilename() === $filename) {
                    $results[] = $file->getPathname();
                }
            }
        }
        return array_unique($results);
    }
}
