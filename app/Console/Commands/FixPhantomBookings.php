<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;
use Carbon\Carbon;

class FixPhantomBookings extends Command
{
    protected $signature = 'bookings:fix-phantom 
                            {--check : Только диагностика, без изменений}
                            {--force : Исправить без подтверждения}';
    
    protected $description = 'Находит и исправляет фантомные бронирования (availability=9 без booked_expire, старые даты)';

    public function handle()
    {
        $this->info('=== ДИАГНОСТИКА БРОНИРОВАНИЙ ===');
        $this->newLine();

        // 1. Все товары со статусом "Забронировано"
        $allBooked = OldProduct::where('availability', 9)->get();
        $this->info("Товаров со статусом 'Забронировано' (availability=9): {$allBooked->count()}");
        $this->newLine();

        if ($allBooked->isEmpty()) {
            $this->info('✅ Нет забронированных товаров');
            return Command::SUCCESS;
        }

        // Классификация
        $normal = [];
        $phantomNoExpire = [];
        $phantomOldDate = [];
        $phantomNoBookedAt = [];

        foreach ($allBooked as $product) {
            $bookedAt = $product->booked_at;
            $bookedExpire = $product->booked_expire;
            $bookedBy = $product->booked_by;

            if (empty($bookedExpire)) {
                $phantomNoExpire[] = $product;
            } elseif (Carbon::parse($bookedExpire)->isPast()) {
                $phantomOldDate[] = $product;
            } elseif (empty($bookedAt)) {
                $phantomNoBookedAt[] = $product;
            } else {
                $normal[] = $product;
            }
        }

        // Вывод нормальных
        $this->info("✅ Нормальных (с корректным booked_expire в будущем): " . count($normal));
        if (!empty($normal)) {
            $this->table(
                ['ID', 'Артикул', 'Название', 'Забронировано', 'Истекает', 'Менеджер'],
                collect($normal)->take(10)->map(fn($p) => [
                    $p->id,
                    $p->model ?? '—',
                    mb_substr($p->name, 0, 40),
                    $p->booked_at ? Carbon::parse($p->booked_at)->format('d.m.Y') : 'NULL',
                    $p->booked_expire ? Carbon::parse($p->booked_expire)->format('d.m.Y H:i') : 'NULL',
                    $p->booked_by ?? '—',
                ])
            );
        }
        $this->newLine();

        // Вывод фантомных — без booked_expire
        $this->error("❌ ФАНТОМНЫЕ (booked_expire = NULL): " . count($phantomNoExpire));
        if (!empty($phantomNoExpire)) {
            $this->table(
                ['ID', 'Артикул', 'Название', 'booked_at', 'booked_expire', 'booked_by'],
                collect($phantomNoExpire)->map(fn($p) => [
                    $p->id,
                    $p->model ?? '—',
                    mb_substr($p->name, 0, 40),
                    $p->booked_at ? Carbon::parse($p->booked_at)->format('d.m.Y H:i') : 'NULL',
                    'NULL',
                    $p->booked_by ?? 'NULL',
                ])
            );
        }
        $this->newLine();

        // Вывод просроченных
        $this->warn("⚠️  ПРОСРОЧЕННЫЕ (booked_expire в прошлом): " . count($phantomOldDate));
        if (!empty($phantomOldDate)) {
            $this->table(
                ['ID', 'Артикул', 'Название', 'booked_at', 'booked_expire', 'booked_by'],
                collect($phantomOldDate)->take(20)->map(fn($p) => [
                    $p->id,
                    $p->model ?? '—',
                    mb_substr($p->name, 0, 40),
                    $p->booked_at ? Carbon::parse($p->booked_at)->format('d.m.Y H:i') : 'NULL',
                    $p->booked_expire ? Carbon::parse($p->booked_expire)->format('d.m.Y H:i') : 'NULL',
                    $p->booked_by ?? 'NULL',
                ])
            );
        }
        $this->newLine();

        // Вывод без booked_at
        if (!empty($phantomNoBookedAt)) {
            $this->warn("⚠️  БЕЗ ДАТЫ БРОНИРОВАНИЯ (booked_at = NULL): " . count($phantomNoBookedAt));
            $this->table(
                ['ID', 'Артикул', 'Название', 'booked_at', 'booked_expire', 'booked_by'],
                collect($phantomNoBookedAt)->map(fn($p) => [
                    $p->id,
                    $p->model ?? '—',
                    mb_substr($p->name, 0, 40),
                    'NULL',
                    $p->booked_expire ? Carbon::parse($p->booked_expire)->format('d.m.Y H:i') : 'NULL',
                    $p->booked_by ?? 'NULL',
                ])
            );
            $this->newLine();
        }

        // 2. Orphaned booking-поля (availability != 9, но есть booked_at/booked_by)
        $orphaned = OldProduct::where('availability', '!=', 9)
            ->where(function ($q) {
                $q->whereNotNull('booked_at')
                  ->orWhereNotNull('booked_by')
                  ->orWhereNotNull('booked_expire');
            })
            ->get();

        if ($orphaned->isNotEmpty()) {
            $this->warn("⚠️  ORPHANED booking-поля (availability != 9, но есть booked_at/booked_by): {$orphaned->count()}");
            $this->table(
                ['ID', 'Артикул', 'Availability', 'booked_at', 'booked_by'],
                $orphaned->take(20)->map(fn($p) => [
                    $p->id,
                    $p->model ?? '—',
                    $p->availability,
                    $p->booked_at ? Carbon::parse($p->booked_at)->format('d.m.Y') : 'NULL',
                    $p->booked_by ?? 'NULL',
                ])
            );
            $this->newLine();
        }

        // Итого проблемных
        $totalProblems = count($phantomNoExpire) + count($phantomOldDate) + count($phantomNoBookedAt) + $orphaned->count();

        if ($totalProblems === 0) {
            $this->info('✅ Все бронирования в порядке!');
            return Command::SUCCESS;
        }

        $this->error("Всего проблемных записей: {$totalProblems}");
        $this->newLine();

        if ($this->option('check')) {
            $this->info('Режим диагностики. Изменений не внесено.');
            $this->newLine();
            $this->info('Для исправления запустите: php artisan bookings:fix-phantom');
            return Command::SUCCESS;
        }

        if (!$this->option('force')) {
            if (!$this->confirm("Снять все фантомные/просроченные брони и очистить orphaned поля ({$totalProblems} записей)?")) {
                $this->info('Отменено.');
                return Command::SUCCESS;
            }
        }

        // Исправление
        $fixed = 0;

        // Снимаем фантомные (без expire)
        foreach ($phantomNoExpire as $product) {
            \Log::warning('[BOOKING:FIX_PHANTOM] Снятие фантомной брони', [
                'product_id' => $product->id,
                'booked_at' => $product->booked_at,
                'booked_by' => $product->booked_by,
            ]);

            // Используем DB::table чтобы обойти observer и не зациклиться
            \DB::connection('production')->table('products')
                ->where('id', $product->id)
                ->update([
                    'availability' => 7,
                    'online' => 1,
                    'booked_by' => null,
                    'booked_at' => null,
                    'booked_expire' => null,
                ]);

            $fixed++;
            $this->info("  ✅ ID {$product->id}: бронь снята");
        }

        // Снимаем просроченные
        foreach ($phantomOldDate as $product) {
            \DB::connection('production')->table('products')
                ->where('id', $product->id)
                ->update([
                    'availability' => 7,
                    'online' => 1,
                    'booked_by' => null,
                    'booked_at' => null,
                    'booked_expire' => null,
                ]);

            $fixed++;
            $this->info("  ✅ ID {$product->id}: просроченная бронь снята");
        }

        // Снимаем без booked_at
        foreach ($phantomNoBookedAt as $product) {
            \DB::connection('production')->table('products')
                ->where('id', $product->id)
                ->update([
                    'availability' => 7,
                    'online' => 1,
                    'booked_by' => null,
                    'booked_at' => null,
                    'booked_expire' => null,
                ]);

            $fixed++;
            $this->info("  ✅ ID {$product->id}: бронь без даты снята");
        }

        // Чистим orphaned
        foreach ($orphaned as $product) {
            \DB::connection('production')->table('products')
                ->where('id', $product->id)
                ->update([
                    'booked_by' => null,
                    'booked_at' => null,
                    'booked_expire' => null,
                ]);

            $this->info("  ✅ ID {$product->id}: orphaned поля очищены");
        }

        $this->newLine();
        $this->info("=== ИТОГО ===");
        $this->info("Снято фантомных/просроченных броней: {$fixed}");
        $this->info("Очищено orphaned записей: {$orphaned->count()}");
        $this->info('✅ Готово!');

        return Command::SUCCESS;
    }
}
