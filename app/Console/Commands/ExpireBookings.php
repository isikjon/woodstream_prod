<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;
use Carbon\Carbon;

class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';
    
    protected $description = 'Автоматически снимает бронь с товаров через 4 дня и чистит фантомные брони';

    public function handle()
    {
        $count = 0;

        // 1. Стандартная обработка: booked_expire задан и просрочен
        $expiredProducts = OldProduct::where('availability', 9)
            ->whereNotNull('booked_expire')
            ->where('booked_expire', '<=', now())
            ->get();

        foreach ($expiredProducts as $product) {
            \Log::info('[BOOKING:EXPIRE] Снятие просроченной брони', [
                'product_id' => $product->id,
                'booked_at' => $product->booked_at,
                'booked_expire' => $product->booked_expire,
                'booked_by' => $product->booked_by,
            ]);

            $product->update([
                'availability' => 7,
                'online' => true,
                'booked_by' => null,
                'booked_at' => null,
                'booked_expire' => null,
            ]);
            
            $count++;
            $this->info("Снята просроченная бронь с товара ID {$product->id}: {$product->name}");
        }

        // 2. Фантомные брони: availability=9, но booked_expire = NULL
        $phantomProducts = OldProduct::where('availability', 9)
            ->whereNull('booked_expire')
            ->get();

        foreach ($phantomProducts as $product) {
            // Если booked_at старше 4 дней или отсутствует — снимаем бронь
            $bookedAt = $product->booked_at;
            $shouldExpire = !$bookedAt || Carbon::parse($bookedAt)->addDays(4)->isPast();

            if ($shouldExpire) {
                \Log::warning('[BOOKING:PHANTOM] Снятие фантомной брони (booked_expire=NULL)', [
                    'product_id' => $product->id,
                    'booked_at' => $product->booked_at,
                    'booked_by' => $product->booked_by,
                    'availability' => $product->availability,
                ]);

                $product->update([
                    'availability' => 7,
                    'online' => true,
                    'booked_by' => null,
                    'booked_at' => null,
                    'booked_expire' => null,
                ]);

                $count++;
                $this->warn("Снята ФАНТОМНАЯ бронь с товара ID {$product->id}: {$product->name} (booked_at: " . ($bookedAt ?: 'NULL') . ")");
            } else {
                // booked_at свежая (< 4 дней), но нет booked_expire — ставим expire
                $expire = Carbon::parse($bookedAt)->addDays(4);
                $product->update(['booked_expire' => $expire]);

                \Log::warning('[BOOKING:FIX] Установлен booked_expire для брони без даты истечения', [
                    'product_id' => $product->id,
                    'booked_at' => $product->booked_at,
                    'booked_expire' => $expire,
                ]);

                $this->warn("Установлен booked_expire для товара ID {$product->id}: {$expire->format('d.m.Y H:i')}");
            }
        }

        // 3. Аномалии: есть booked_at/booked_by, но availability != 9 — чистим мусор
        $orphanedBookings = OldProduct::where('availability', '!=', 9)
            ->where(function ($q) {
                $q->whereNotNull('booked_at')
                  ->orWhereNotNull('booked_by')
                  ->orWhereNotNull('booked_expire');
            })
            ->get();

        $orphanCount = 0;
        foreach ($orphanedBookings as $product) {
            \Log::info('[BOOKING:CLEANUP] Очистка orphaned booking-полей (availability != 9)', [
                'product_id' => $product->id,
                'availability' => $product->availability,
                'booked_at' => $product->booked_at,
                'booked_by' => $product->booked_by,
                'booked_expire' => $product->booked_expire,
            ]);

            $product->update([
                'booked_by' => null,
                'booked_at' => null,
                'booked_expire' => null,
            ]);
            $orphanCount++;
        }

        if ($orphanCount > 0) {
            $this->info("Очищены orphaned booking-поля у {$orphanCount} товаров");
        }

        if ($count === 0 && $orphanCount === 0) {
            $this->info('Нет товаров с истекшей или фантомной бронью');
        } else {
            $this->info("Всего снято броней: {$count}, очищено orphaned: {$orphanCount}");
        }

        return Command::SUCCESS;
    }
}

