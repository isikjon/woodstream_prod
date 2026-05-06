<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;

class ProductsCheckPhotos extends Command
{
    protected $signature = 'products:check-photos
                            {articuls* : Артикулы через пробел, напр. Арт-И3575 Арт-И3580}';

    protected $description = 'По артикулам найти товары в БД и проверить наличие файлов фото (аватар, галерея) на диске';

    public function handle(): int
    {
        $articuls = $this->argument('articuls');
        $articuls = is_array($articuls) ? $articuls : array_filter(preg_split('/[\s,]+/', (string) $articuls));

        if (empty($articuls)) {
            $this->error('Укажите хотя бы один артикул.');
            return Command::FAILURE;
        }

        $products = OldProduct::whereIn('model', $articuls)->orderBy('id')->get();

        if ($products->isEmpty()) {
            $this->warn('В базе не найдено ни одного товара с артикулами: ' . implode(', ', $articuls));
            return Command::SUCCESS;
        }

        $this->info('Найдено товаров: ' . $products->count());
        $this->newLine();

        foreach ($products as $product) {
            $this->info('--- ID ' . $product->id . ' | ' . $product->model . ' | ' . $product->name . ' ---');

            $avatarPath = $product->avatar;
            if (empty($avatarPath)) {
                $this->line('  Аватар: в БД не задан');
            } else {
                $resolved = $this->resolveFilePath($avatarPath);
                $this->line('  Аватар: ' . $avatarPath . ' → ' . ($resolved ? '✅ файл есть' : '❌ файла нет'));
            }

            $images = is_string($product->images) ? json_decode($product->images, true) : $product->images;
            if (!is_array($images) || empty($images)) {
                $this->line('  Галерея: в БД не задана');
            } else {
                foreach ($images as $i => $path) {
                    if (empty($path)) {
                        $this->line("  Галерея [{$i}]: пусто");
                    } else {
                        $resolved = $this->resolveFilePath($path);
                        $this->line("  Галерея [{$i}]: " . $path . ' → ' . ($resolved ? '✅' : '❌'));
                    }
                }
            }

            $this->newLine();
        }

        return Command::SUCCESS;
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
}
