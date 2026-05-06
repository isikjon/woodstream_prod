<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LocalVkPublisherConfigTest extends TestCase
{
    protected string $testStoragePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testStoragePath = base_path('tests/tmp/storage-config-feature');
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

    public function test_config_can_be_saved_and_read_back_via_http_endpoints(): void
    {
        $payload = [
            'telegram_channel' => '@woodstream_test',
            'telegram_post_bot_token' => '123456:TEST_TOKEN',
            'telegram_fetch_chat_id' => '5647814502',
            'vk_channel_url_fragment' => 'vk.com/im/channels/-237047880',
            'whatsapp_chat_name' => 'wood-test',
        ];

        $save = $this->postJson(route('local.vk-publisher.config-settings'), $payload);
        $save->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('config.telegram_channel', 'woodstream_test')
            ->assertJsonPath('config.telegram_post_bot_token', '123456:TEST_TOKEN')
            ->assertJsonPath('config.telegram_fetch_chat_id', '5647814502')
            ->assertJsonPath('config.vk_channel_url_fragment', 'vk.com/im/channels/-237047880')
            ->assertJsonPath('config.whatsapp_chat_name', 'wood-test');

        $status = $this->getJson(route('local.vk-publisher.config-status'));
        $status->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('config.telegram_channel', 'woodstream_test')
            ->assertJsonPath('config.telegram_post_bot_token', '123456:TEST_TOKEN')
            ->assertJsonPath('config.telegram_fetch_chat_id', '5647814502')
            ->assertJsonPath('config.vk_channel_url_fragment', 'vk.com/im/channels/-237047880')
            ->assertJsonPath('config.whatsapp_chat_name', 'wood-test');

        $configFile = $this->testStoragePath . '/app/local-vk-automation/publisher-config.json';
        $this->assertFileExists($configFile);

        $raw = json_decode((string) file_get_contents($configFile), true);
        $this->assertSame('woodstream_test', $raw['telegram_channel'] ?? null);
        $this->assertSame('123456:TEST_TOKEN', $raw['telegram_post_bot_token'] ?? null);
        $this->assertSame('5647814502', $raw['telegram_fetch_chat_id'] ?? null);
        $this->assertSame('vk.com/im/channels/-237047880', $raw['vk_channel_url_fragment'] ?? null);
        $this->assertSame('wood-test', $raw['whatsapp_chat_name'] ?? null);
    }
}
