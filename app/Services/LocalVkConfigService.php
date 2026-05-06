<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

class LocalVkConfigService
{
    protected string $dir;
    protected string $configFile;

    public function __construct()
    {
        $this->dir = storage_path('app/local-vk-automation');
        $this->configFile = $this->dir . '/publisher-config.json';

        File::ensureDirectoryExists($this->dir, 0755);

        if (!is_file($this->configFile)) {
            $this->writeConfig($this->defaultConfig());
        }
    }

    public function defaultConfig(): array
    {
        return [
            'telegram_channel' => trim((string) env('TG_QUEUE_CHANNEL', 'woodstream')) ?: 'woodstream',
            'telegram_post_bot_token' => trim((string) env('TELEGRAM_POST_BOT_TOKEN', '')),
            'telegram_fetch_chat_id' => trim((string) (env('TELEGRAM_FETCH_CHAT_ID') ?: env('TELEGRAM_NOTIFICATION_CHAT_ID', ''))),
            'vk_channel_url_fragment' => trim((string) env('VK_LOCAL_CHANNEL_URL_FRAGMENT', 'vk.com/im/channels/-237047880')) ?: 'vk.com/im/channels/-237047880',
            'whatsapp_chat_name' => trim((string) (env('WA_DESKTOP_CHAT_NAME') ?: env('WHATSAPP_LOCAL_CHAT_NAME', 'wood'))) ?: 'wood',
            'updated_at' => null,
        ];
    }

    public function getConfig(): array
    {
        $raw = [];
        if (is_file($this->configFile)) {
            $decoded = json_decode((string) file_get_contents($this->configFile), true);
            if (is_array($decoded)) {
                $raw = $decoded;
            }
        }

        return $this->normalizeConfig(array_merge($this->defaultConfig(), $raw));
    }

    public function updateConfig(array $changes): array
    {
        $config = array_merge($this->getConfig(), $changes);
        $config = $this->normalizeConfig($config);
        $config['updated_at'] = now()->toIso8601String();

        $this->writeConfig($config);

        return $config;
    }

    public function buildProcessEnv(): array
    {
        $config = $this->getConfig();
        $env = [];

        if ($config['telegram_post_bot_token'] !== '') {
            $env['TELEGRAM_POST_BOT_TOKEN'] = $config['telegram_post_bot_token'];
            $env['TELEGRAM_BOT_TOKEN'] = $config['telegram_post_bot_token'];
        }

        if ($config['telegram_fetch_chat_id'] !== '') {
            $env['TELEGRAM_FETCH_CHAT_ID'] = $config['telegram_fetch_chat_id'];
            $env['TELEGRAM_NOTIFICATION_CHAT_ID'] = $config['telegram_fetch_chat_id'];
        }

        if ($config['whatsapp_chat_name'] !== '') {
            $env['WA_DESKTOP_CHAT_NAME'] = $config['whatsapp_chat_name'];
            $env['WHATSAPP_LOCAL_CHAT_NAME'] = $config['whatsapp_chat_name'];
        }

        if ($config['vk_channel_url_fragment'] !== '') {
            $env['VK_LOCAL_CHANNEL_URL_FRAGMENT'] = $config['vk_channel_url_fragment'];
        }

        if ($config['telegram_channel'] !== '') {
            $env['TG_QUEUE_CHANNEL'] = $config['telegram_channel'];
        }

        $nodeBinary = trim((string) env('WOODSTREAM_NODE_BINARY', ''));
        if ($nodeBinary !== '') {
            $env['WOODSTREAM_NODE_BINARY'] = $nodeBinary;
        }

        foreach ([
            'WOODSTREAM_PUBLISH_FLOW',
            'WOODSTREAM_SELENIUM_URL',
            'WOODSTREAM_SERVER_NODE_IMAGE',
            'WOODSTREAM_SERVER_DOCKER_NETWORK',
        ] as $key) {
            $value = trim((string) env($key, ''));
            if ($value !== '') {
                $env[$key] = $value;
            }
        }

        return $env;
    }

    protected function normalizeConfig(array $config): array
    {
        return [
            'telegram_channel' => ltrim(trim((string) ($config['telegram_channel'] ?? 'woodstream')), '@') ?: 'woodstream',
            'telegram_post_bot_token' => trim((string) ($config['telegram_post_bot_token'] ?? '')),
            'telegram_fetch_chat_id' => trim((string) ($config['telegram_fetch_chat_id'] ?? '')),
            'vk_channel_url_fragment' => trim((string) ($config['vk_channel_url_fragment'] ?? 'vk.com/im/channels/-237047880')) ?: 'vk.com/im/channels/-237047880',
            'whatsapp_chat_name' => trim((string) ($config['whatsapp_chat_name'] ?? 'wood')) ?: 'wood',
            'updated_at' => $config['updated_at'] ?? null,
        ];
    }

    protected function writeConfig(array $config): void
    {
        file_put_contents(
            $this->configFile,
            json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }
}
