<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;

class LocalVkPreflightService
{
    public function __construct(
        protected LocalVkConfigService $configService,
    ) {
    }

    public function getStatus(): array
    {
        $config = $this->configService->getConfig();

        $checks = [
            [
                'key' => 'config_complete',
                'title' => 'Настройки публикации заполнены',
                'description' => 'Заполни Telegram, VK и WhatsApp настройки в панели, чтобы пайплайн мог работать на этом Mac.',
                'required' => true,
                'passed' => $this->isConfigComplete($config),
                'action' => null,
                'action_label' => null,
                'ui_action' => 'open_config',
                'ui_action_label' => 'Открыть настройки',
            ],
            [
                'key' => 'chrome_installed',
                'title' => 'Google Chrome установлен',
                'description' => 'Живая публикация в VK использует локальную сессию Google Chrome.',
                'required' => true,
                'passed' => $this->isApplicationInstalled('Google Chrome'),
                'action' => 'download_chrome',
                'action_label' => 'Скачать Chrome',
                'ui_action' => null,
                'ui_action_label' => null,
            ],
            [
                'key' => 'whatsapp_installed',
                'title' => 'WhatsApp Desktop установлен',
                'description' => 'Локальный пайплайн публикует в WhatsApp только через настольное приложение.',
                'required' => true,
                'passed' => $this->isApplicationInstalled('WhatsApp'),
                'action' => 'download_whatsapp',
                'action_label' => 'Скачать WhatsApp',
                'ui_action' => null,
                'ui_action_label' => null,
            ],
            [
                'key' => 'accessibility_enabled',
                'title' => 'Доступ к управлению macOS выдан',
                'description' => 'Нужен доступ в Privacy → Accessibility, иначе автоматизация окон и клавиш не сможет работать.',
                'required' => true,
                'passed' => $this->hasSystemEventsAccess(),
                'action' => 'open_accessibility',
                'action_label' => 'Открыть Accessibility',
                'ui_action' => null,
                'ui_action_label' => null,
            ],
        ];

        $blocking = array_values(array_filter(
            $checks,
            fn (array $check) => ($check['required'] ?? false) && !($check['passed'] ?? false)
        ));

        return [
            'ready' => count($blocking) === 0,
            'blocking_count' => count($blocking),
            'checks' => $checks,
            'manual_steps' => [
                [
                    'key' => 'vk_login',
                    'title' => 'Войти в VK в Google Chrome',
                    'description' => 'На этом Mac нужна живая сессия нужного VK-аккаунта прямо в Google Chrome.',
                    'action' => 'open_chrome',
                    'action_label' => 'Открыть Chrome',
                ],
                [
                    'key' => 'wa_login',
                    'title' => 'Войти в WhatsApp Desktop',
                    'description' => 'WhatsApp Desktop должен быть авторизован через QR и готов к работе.',
                    'action' => 'open_whatsapp',
                    'action_label' => 'Открыть WhatsApp',
                ],
                [
                    'key' => 'wa_chat_open',
                    'title' => 'Открыть нужный чат WhatsApp',
                    'description' => 'Перед автопостингом нужная группа должна быть уже открыта в WhatsApp Desktop.',
                    'action' => 'open_whatsapp',
                    'action_label' => 'Открыть WhatsApp',
                ],
                [
                    'key' => 'automation_permission',
                    'title' => 'Проверить Privacy → Automation',
                    'description' => 'Если macOS просит разрешить управление Chrome, Finder или WhatsApp, включи его в Privacy → Automation.',
                    'action' => 'open_automation',
                    'action_label' => 'Открыть Automation',
                ],
            ],
            'summary' => count($blocking) === 0
                ? 'Обязательные проверки пройдены. Осталось убедиться, что VK и WhatsApp уже авторизованы.'
                : 'Есть обязательные шаги, которые нужно пройти перед автономным запуском.',
        ];
    }

    public function performAction(string $action): array
    {
        match ($action) {
            'open_chrome' => $this->runAction(['/usr/bin/open', '-a', 'Google Chrome'], 'Не удалось открыть Google Chrome.'),
            'open_whatsapp' => $this->runAction(['/usr/bin/open', '-a', 'WhatsApp'], 'Не удалось открыть WhatsApp Desktop.'),
            'open_accessibility' => $this->runAction(['/usr/bin/open', 'x-apple.systempreferences:com.apple.preference.security?Privacy_Accessibility'], 'Не удалось открыть настройки Accessibility.'),
            'open_automation' => $this->runAction(['/usr/bin/open', 'x-apple.systempreferences:com.apple.preference.security?Privacy_Automation'], 'Не удалось открыть настройки Automation.'),
            'download_chrome' => $this->runAction(['/usr/bin/open', 'https://www.google.com/chrome/'], 'Не удалось открыть страницу загрузки Google Chrome.'),
            'download_whatsapp' => $this->runAction(['/usr/bin/open', 'https://www.whatsapp.com/download'], 'Не удалось открыть страницу загрузки WhatsApp Desktop.'),
            default => throw new \InvalidArgumentException('Неизвестное действие preflight: ' . $action),
        };

        return [
            'ok' => true,
            'action' => $action,
            'message' => 'Действие выполнено: ' . $action,
            'status' => $this->getStatus(),
        ];
    }

    public function isConfigComplete(array $config): bool
    {
        $requiredKeys = [
            'telegram_channel',
            'telegram_post_bot_token',
            'telegram_fetch_chat_id',
            'vk_channel_url_fragment',
            'whatsapp_chat_name',
        ];

        foreach ($requiredKeys as $key) {
            if (trim((string) ($config[$key] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }

    protected function isApplicationInstalled(string $appName): bool
    {
        $result = Process::timeout(5)->run(['/usr/bin/open', '-Ra', $appName]);

        return $result->successful();
    }

    protected function hasSystemEventsAccess(): bool
    {
        $result = Process::timeout(5)->run([
            '/usr/bin/osascript',
            '-e',
            'tell application "System Events" to count processes',
        ]);

        return $result->successful();
    }

    protected function runAction(array $command, string $errorMessage): void
    {
        $result = Process::timeout(10)->run($command);

        if (!$result->successful()) {
            $details = trim($result->errorOutput() ?: $result->output());
            throw new \RuntimeException($details !== '' ? $details : $errorMessage);
        }
    }
}
