<?php

namespace Tests\Feature;

use App\Services\LocalVkAutomationService;
use App\Services\LocalVkConfigService;
use App\Services\LocalVkPublisherService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class LocalVkPublisherRuntimeConfigTest extends TestCase
{
    protected string $testStoragePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testStoragePath = base_path('tests/tmp/storage-config-runtime');
        File::deleteDirectory($this->testStoragePath);
        File::ensureDirectoryExists($this->testStoragePath);

        $this->app->useStoragePath($this->testStoragePath);
        putenv('LOCAL_VK_PUBLISHER_ENABLED=true');
        $_ENV['LOCAL_VK_PUBLISHER_ENABLED'] = 'true';
        $_SERVER['LOCAL_VK_PUBLISHER_ENABLED'] = 'true';
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->testStoragePath);
        parent::tearDown();
    }

    public function test_sync_from_telegram_uses_saved_config_for_channel_and_process_env(): void
    {
        app(LocalVkConfigService::class)->updateConfig([
            'telegram_channel' => 'woodstream_runtime',
            'telegram_post_bot_token' => '999:ABC',
            'telegram_fetch_chat_id' => '777000',
            'vk_channel_url_fragment' => 'vk.com/im/channels/-100',
            'whatsapp_chat_name' => 'wood-runtime',
        ]);

        Process::fake([
            '*' => Process::result('sync ok', '', 0),
        ]);
        Process::preventStrayProcesses();

        $result = app(LocalVkPublisherService::class)->syncFromTelegram('', 7, 'auto');

        $this->assertTrue($result['ok']);

        Process::assertRan(function ($process, $processResult) {
            return $process->path === base_path()
                && $process->command === [
                    PHP_BINARY,
                    'artisan',
                    'tg:fetch-queue',
                    '--channel=woodstream_runtime',
                    '--limit=7',
                    '--method=auto',
                ]
                && ($process->environment['TELEGRAM_POST_BOT_TOKEN'] ?? null) === '999:ABC'
                && ($process->environment['TELEGRAM_BOT_TOKEN'] ?? null) === '999:ABC'
                && ($process->environment['TELEGRAM_FETCH_CHAT_ID'] ?? null) === '777000'
                && ($process->environment['TELEGRAM_NOTIFICATION_CHAT_ID'] ?? null) === '777000'
                && ($process->environment['VK_LOCAL_CHANNEL_URL_FRAGMENT'] ?? null) === 'vk.com/im/channels/-100'
                && ($process->environment['WA_DESKTOP_CHAT_NAME'] ?? null) === 'wood-runtime'
                && ($process->environment['WHATSAPP_LOCAL_CHAT_NAME'] ?? null) === 'wood-runtime'
                && ($process->environment['TG_QUEUE_CHANNEL'] ?? null) === 'woodstream_runtime'
                && $processResult->successful();
        });
    }

    public function test_background_tick_uses_saved_telegram_channel_after_user_updates_settings(): void
    {
        app(LocalVkConfigService::class)->updateConfig([
            'telegram_channel' => 'woodstream_background',
            'telegram_post_bot_token' => '123:TOKEN',
            'telegram_fetch_chat_id' => '9001',
            'vk_channel_url_fragment' => 'vk.com/im/channels/-200',
            'whatsapp_chat_name' => 'wood-bg',
        ]);

        $automation = app(LocalVkAutomationService::class);
        $automation->updateSettings([
            'auto_sync_enabled' => true,
            'auto_publish_enabled' => false,
            'sync_limit' => 11,
            'method' => 'auto',
        ]);

        $publisher = $this->createMock(LocalVkPublisherService::class);
        $publisher->expects($this->once())
            ->method('syncFromTelegram')
            ->with('woodstream_background', 11, 'auto')
            ->willReturn([
                'ok' => true,
                'output' => 'sync ok',
                'error_output' => '',
            ]);

        $summary = $automation->tick($publisher);

        $this->assertTrue($summary['sync']['ok'] ?? false);
        $runtime = $automation->getRuntime();
        $this->assertSame(true, $runtime['last_sync_ok']);
        $this->assertStringContainsString('sync=ok', (string) ($runtime['last_summary'] ?? ''));
    }
}
