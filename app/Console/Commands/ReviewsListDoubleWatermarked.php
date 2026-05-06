<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Review;

/**
 * Список отзывов с картинками начиная с даты двойного ватермарка (18.07.2018).
 * Нужен для восстановления: положите оригиналы без ватермарка в
 * public/images/content/reviews/originals/ и запустите:
 *   php artisan watermark:apply-all --reviews --from-originals
 */
class ReviewsListDoubleWatermarked extends Command
{
    protected $signature = 'reviews:list-double-watermarked
                            {--date= : Только одна дата (Y-m-d), напр. 2018-07-18}
                            {--since= : Дата от (Y-m-d), отзывы с этой даты и позже; без --date и --since = 2018-07-18}
                            {--export= : Путь к CSV для экспорта}';

    protected $description = 'Список отзывов с изображениями (по дате или с даты) для восстановления из оригиналов';

    public function handle(): int
    {
        $dateOpt = $this->option('date');
        $sinceOpt = $this->option('since');
        $exportPath = $this->option('export');

        $query = Review::withoutGlobalScopes()
            ->where('type', 'feedback')
            ->whereNotNull('image')
            ->where('image', '!=', '');

        if ($dateOpt !== null && $dateOpt !== '') {
            // Только одна дата — именно 18.07.2018 или любая другая
            $dayStart = \Carbon\Carbon::parse($dateOpt)->startOfDay();
            $dayEnd = $dayStart->copy()->endOfDay();
            $query->whereBetween('created_at', [$dayStart, $dayEnd]);
            $label = "за {$dateOpt}";
        } else {
            $since = $sinceOpt !== null && $sinceOpt !== '' ? $sinceOpt : '2018-07-18';
            $date = \Carbon\Carbon::parse($since)->startOfDay();
            $query->where('created_at', '>=', $date);
            $label = "с {$since}";
        }

        $reviews = $query->orderBy('created_at')->get(['id', 'name', 'image', 'created_at']);

        $this->info("Отзывов с картинками {$label}: " . $reviews->count());
        $this->newLine();

        $resolver = new class {
            public function resolvePath(Review $review): ?string
            {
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
            }
        };

        $rows = [];
        foreach ($reviews as $review) {
            $resolved = $resolver->resolvePath($review);
            $rows[] = [
                'id' => $review->id,
                'created_at' => $review->created_at->format('Y-m-d H:i:s'),
                'name' => $review->name,
                'image_db' => $review->image,
                'resolved_path' => $resolved ?? '',
                'file_exists' => $resolved ? 'да' : 'нет',
                'originals_path' => $resolved ? 'images/content/reviews/originals/' . basename($resolved) : '',
            ];
        }

        $this->table(
            ['id', 'created_at', 'name', 'image (БД)', 'resolved_path', 'есть файл', 'путь для оригинала'],
            array_map(fn ($r) => [
                $r['id'],
                $r['created_at'],
                \Str::limit($r['name'], 20),
                \Str::limit($r['image_db'], 35),
                \Str::limit($r['resolved_path'], 45),
                $r['file_exists'],
                $r['originals_path'],
            ], $rows)
        );

        if ($exportPath && $rows !== []) {
            $fp = fopen($exportPath, 'w');
            if (!$fp) {
                $this->error("Не удалось создать файл: {$exportPath}");
                return Command::FAILURE;
            }
            fputcsv($fp, array_keys($rows[0]));
            foreach ($rows as $r) {
                fputcsv($fp, $r);
            }
            fclose($fp);
            $this->info("Экспорт сохранён: {$exportPath}");
        } elseif ($exportPath && $rows === []) {
            $this->warn('Нет записей для экспорта.');
        }

        $this->newLine();
        $this->comment('Чтобы восстановить фото без двойного ватермарка:');
        $this->comment('1. Положите оригиналы (без ватермарка) в каталог: public/images/content/reviews/originals/');
        $this->comment('2. Имена файлов должны совпадать с колонкой "resolved_path" (только имя файла).');
        $this->comment('3. Запустите: php artisan watermark:apply-all --reviews --from-originals');

        return Command::SUCCESS;
    }
}
