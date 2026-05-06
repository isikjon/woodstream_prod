<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('duty:rotate --days=30')->dailyAt('00:01');
Schedule::command('novofon:update-forwarding')->dailyAt('00:02');
Schedule::command('duty:rotate --heal')->cron('5,15,25,35,45,55 * * * *');
Schedule::command('bookings:expire')->hourly();
Schedule::command('backup:database')->hourly();
Schedule::command('products:recalculate-views-6m')->dailyAt('03:15');

// Старый TG -> VK pipeline. По умолчанию выключен, чтобы не конфликтовать
// с новым локальным пайплайном VK + WhatsApp Desktop.
if (filter_var(env('TGVK_AUTOPUBLISH_ENABLED', false), FILTER_VALIDATE_BOOL)) {
    Schedule::command('tgvk:publish-pending --limit=10')
        ->everyMinute()
        ->withoutOverlapping()
        ->runInBackground();
}

if (filter_var(env('LOCAL_VK_AUTOPUBLISH_ENABLED', false), FILTER_VALIDATE_BOOL)) {
    $channel = env('LOCAL_VK_AUTOPUBLISH_CHANNEL', 'woodstream');
    $syncLimit = (int) env('LOCAL_VK_AUTOPUBLISH_SYNC_LIMIT', 20);
    $publishLimit = (int) env('LOCAL_VK_AUTOPUBLISH_PUBLISH_LIMIT', 10);
    $method = env('LOCAL_VK_AUTOPUBLISH_METHOD', 'auto');

    Schedule::command("local-vk:process --channel={$channel} --sync-limit={$syncLimit} --publish-limit={$publishLimit} --method={$method}")
        ->everyMinute()
        ->withoutOverlapping()
        ->runInBackground();
}

// Авто-синхронизация status ↔ online каждые 5 минут
// Ловит изменения из старой админки (old.woodstream.online), которая пишет только status
Schedule::call(function () {
    $fixed = DB::connection('production')->table('products')
        ->whereRaw('COALESCE(online, 0) != COALESCE(status, 0)')
        ->update(['online' => DB::raw('COALESCE(status, 0)')]);
    if ($fixed > 0) {
        \Log::info("[SYNC:STATUS_ONLINE] Авто-синхронизация: обновлено {$fixed} записей (status → online)");
    }
})->everyFiveMinutes()->name('sync-product-status-online')->withoutOverlapping();
