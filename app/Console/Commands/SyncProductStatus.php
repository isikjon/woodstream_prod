<?php

namespace App\Console\Commands;

use App\Models\OldProduct;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncProductStatus extends Command
{
    protected $signature = 'products:sync-status
                            {--check : Только проверка, без изменений}
                            {--direction=online-to-status : Направление: online-to-status или status-to-online}';

    protected $description = 'Синхронизировать поля status и online у всех товаров';

    public function handle(): int
    {
        $checkOnly = $this->option('check');
        $direction = $this->option('direction');

        $this->info('=== Синхронизация status ↔ online ===');
        $this->info("Направление: {$direction}");

        if ($checkOnly) {
            $this->warn('Режим проверки — изменений не будет');
        }

        // Статистика текущего состояния
        $total = OldProduct::count();
        $onlineTrue = OldProduct::where('online', 1)->count();
        $onlineFalse = OldProduct::where('online', '!=', 1)->orWhereNull('online')->count();
        $statusOne = OldProduct::where('status', 1)->count();
        $statusZero = OldProduct::where('status', '!=', 1)->orWhereNull('status')->count();

        $this->newLine();
        $this->info("Всего товаров: {$total}");
        $this->info("online=1: {$onlineTrue}, online=0/null: {$onlineFalse}");
        $this->info("status=1: {$statusOne}, status=0/null: {$statusZero}");

        // Найти рассинхронизированные
        $desyncCount = OldProduct::whereRaw('COALESCE(online, 0) != COALESCE(status, 0)')->count();
        $this->newLine();
        $this->info("Рассинхронизировано: {$desyncCount}");

        if ($desyncCount === 0) {
            $this->info('Всё уже синхронизировано!');
            return self::SUCCESS;
        }

        if ($checkOnly) {
            // Показать примеры
            $examples = OldProduct::whereRaw('COALESCE(online, 0) != COALESCE(status, 0)')
                ->take(10)
                ->get(['id', 'name', 'status', 'online']);

            $this->newLine();
            $this->info('Примеры рассинхрона:');
            $this->table(
                ['ID', 'Название', 'status', 'online'],
                $examples->map(fn($p) => [$p->id, mb_substr($p->name, 0, 40), $p->status, $p->online])->toArray()
            );

            return self::SUCCESS;
        }

        if (!$this->confirm("Синхронизировать {$desyncCount} товаров ({$direction})?")) {
            $this->info('Отменено.');
            return self::SUCCESS;
        }

        // Выполняем синхронизацию массово через SQL (быстро)
        if ($direction === 'online-to-status') {
            $updated = DB::connection('production')->table('products')
                ->whereRaw('COALESCE(online, 0) != COALESCE(status, 0)')
                ->update(['status' => DB::raw('COALESCE(online, 0)')]);
        } else {
            $updated = DB::connection('production')->table('products')
                ->whereRaw('COALESCE(online, 0) != COALESCE(status, 0)')
                ->update(['online' => DB::raw('COALESCE(status, 0)')]);
        }

        $this->info("Обновлено: {$updated}");

        // Проверка после
        $stillDesync = OldProduct::whereRaw('COALESCE(online, 0) != COALESCE(status, 0)')->count();
        if ($stillDesync === 0) {
            $this->info('Синхронизация завершена успешно!');
        } else {
            $this->warn("Осталось рассинхронизированных: {$stillDesync}");
        }

        return self::SUCCESS;
    }
}
