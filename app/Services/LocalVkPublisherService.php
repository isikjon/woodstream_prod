<?php

namespace App\Services;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

class LocalVkPublisherService
{
    protected string $logsDir;

    public function __construct(
        protected TgQueueService $queueService,
        protected LocalVkConfigService $configService,
    ) {
        $this->logsDir = storage_path('app/tg-queue/logs');
        if (!is_dir($this->logsDir)) {
            mkdir($this->logsDir, 0755, true);
        }
    }

    protected function nodeBinary(): string
    {
        $nodeBinary = trim((string) env('WOODSTREAM_NODE_BINARY', ''));

        return $nodeBinary !== '' ? $nodeBinary : 'node';
    }

    protected function isServerPublishFlow(): bool
    {
        return trim((string) env('WOODSTREAM_PUBLISH_FLOW', '')) === 'server';
    }

    protected function buildScriptCommand(string $scriptPath, array $args, array $forwardEnv = []): array
    {
        if (!$this->isServerPublishFlow()) {
            return [
                $this->nodeBinary(),
                $scriptPath,
                ...$args,
            ];
        }

        $nodeImage = trim((string) env('WOODSTREAM_SERVER_NODE_IMAGE', 'node:20-alpine')) ?: 'node:20-alpine';
        $dockerNetwork = trim((string) env('WOODSTREAM_SERVER_DOCKER_NETWORK', 'wood_automation_net')) ?: 'wood_automation_net';
        $seleniumUrl = trim((string) env('WOODSTREAM_SELENIUM_URL', 'http://wood_browser:4444')) ?: 'http://wood_browser:4444';

        $command = [
            'docker',
            'run',
            '--rm',
            '--network',
            $dockerNetwork,
            '-v',
            base_path() . ':/work',
            '-w',
            '/work',
            '-e',
            'WOODSTREAM_PUBLISH_FLOW=server',
            '-e',
            'WOODSTREAM_SELENIUM_URL=' . $seleniumUrl,
        ];

        foreach ($forwardEnv as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $command[] = '-e';
            $command[] = $key . '=' . $value;
        }

        $command[] = $nodeImage;
        $command[] = 'node';
        $command[] = $scriptPath;

        return [
            ...$command,
            ...$args,
        ];
    }

    /**
     * Простая утилита: пишет строку с timestamp в массив timeline и в лог Laravel.
     * Так из одной точки зрения видно последовательность шагов и в файле поста,
     * и в storage/logs/laravel.log.
     */
    protected function step(array &$timeline, string $postId, string $message, array $context = []): void
    {
        $line = '[' . now()->format('H:i:s.v') . '] ' . $message;
        $timeline[] = $line;
        Log::info("[LocalVK][{$postId}] {$message}", $context);
    }

    public function syncFromTelegram(string $channel = 'woodstream', int $limit = 20, string $method = 'scrape'): array
    {
        $config = $this->configService->getConfig();
        $channel = trim($channel) !== '' ? $channel : ($config['telegram_channel'] ?? 'woodstream');
        $command = [
            PHP_BINARY,
            'artisan',
            'tg:fetch-queue',
            "--channel={$channel}",
            "--limit={$limit}",
            "--method={$method}",
        ];

        $result = Process::path(base_path())
            ->env($this->configService->buildProcessEnv())
            ->timeout(180)
            ->run($command);

        $logFile = $this->writeGeneralLog('sync', $command, $result);

        return [
            'ok' => $result->successful(),
            'command' => $this->stringifyCommand($command),
            'output' => trim($result->output()),
            'error_output' => trim($result->errorOutput()),
            'log_file' => basename($logFile),
        ];
    }

    public function publishPost(string $postId): array
    {
        $timeline = [];
        $this->step($timeline, $postId, "============ START publishPost ============");

        $post = $this->queueService->findPost($postId);
        if (!$post) {
            $this->step($timeline, $postId, "Пост не найден в очереди.");
            return [
                'ok' => false,
                'error' => 'Пост не найден в локальной очереди.',
            ];
        }

        if (empty($post['tg_url'])) {
            $this->step($timeline, $postId, "У поста нет tg_url.");
            return [
                'ok' => false,
                'error' => 'У поста нет Telegram URL для публикации.',
            ];
        }

        $attempts = (int) ($post['publish_attempts'] ?? 0) + 1;
        $attemptedAt = now()->toIso8601String();

        $this->step($timeline, $postId, "Попытка #{$attempts}, tg_url={$post['tg_url']}");

        $this->queueService->updatePost($postId, [
            'status' => 'publishing',
            'publish_attempts' => $attempts,
            'last_attempt_at' => $attemptedAt,
            'last_error' => null,
        ]);
        $this->queueService->setPlatformMeta($postId, 'vk', [
            'status' => 'publishing',
            'sent_at' => null,
            'last_error' => null,
            'last_attempt_at' => $attemptedAt,
        ]);
        $this->queueService->setPlatformMeta($postId, 'whatsapp', [
            'status' => 'pending',
            'sent_at' => null,
            'last_error' => null,
            'last_attempt_at' => null,
        ]);

        // VK и WhatsApp Desktop оба управляют GUI приложений.
        // Параллельный запуск здесь ломает фокус окна и горячие клавиши:
        // один процесс активирует Chrome, другой — WhatsApp, и keystroke/paste
        // начинают улетать не туда. Поэтому публикуем строго последовательно:
        // сначала VK, потом WhatsApp Desktop.
        $processEnv = $this->configService->buildProcessEnv();
        $config = $this->configService->getConfig();
        $vkCommand = $this->buildScriptCommand('scripts/vk-live-publish.mjs', [
            '--tg-url=' . $post['tg_url'],
            '--channel-url-fragment=' . ($config['vk_channel_url_fragment'] ?? 'vk.com/im/channels/-237047880'),
        ], $processEnv);
        $waScript = $this->isServerPublishFlow()
            ? 'scripts/wa-live-publish.mjs'
            : 'scripts/wa-desktop-publish.mjs';
        $waCommand = $this->buildScriptCommand($waScript, [
            '--tg-url=' . $post['tg_url'],
        ], $processEnv);
        $waChatName = trim((string) ($config['whatsapp_chat_name'] ?? 'wood'));
        if ($waChatName !== '') {
            $waCommand[] = '--chat-name=' . $waChatName;
        }

        $this->step($timeline, $postId, "[VK] START: " . $this->stringifyCommand($vkCommand));

        $startedAt = microtime(true);
        $vkResult = Process::path(base_path())
            ->env($processEnv)
            ->timeout(900)
            ->run($vkCommand);

        $vkExit = $vkResult->exitCode() ?? -1;
        $vkOk = $vkResult->successful();
        $this->step(
            $timeline,
            $postId,
            "[VK] END: ok={$this->boolText($vkOk)}, exit={$vkExit}, stdout=" . strlen($vkResult->output()) . "b, stderr=" . strlen($vkResult->errorOutput()) . "b"
        );

        // VK мог провалить verify-шаг, но при этом submit был успешным
        // (пост реально опубликован). Считаем такой случай успешным.
        $vkOutput = trim($vkResult->output() . "\n" . $vkResult->errorOutput());
        $vkSubmittedDespiteFail = !$vkOk
            && (str_contains($vkOutput, 'VK SUBMIT OK')
                || str_contains($vkOutput, 'Пост опубликован успешно')
                || str_contains($vkOutput, 'Пост найден на странице VK'));
        $vkConsideredOk = $vkOk || $vkSubmittedDespiteFail;

        if ($vkSubmittedDespiteFail) {
            $this->step(
                $timeline,
                $postId,
                "[VK] verify-шаг упал, но submit прошёл (нашёл маркер 'VK SUBMIT OK' в stdout) — считаю VK успешным."
            );
        }

        $this->step($timeline, $postId, "[WA] START: " . $this->stringifyCommand($waCommand));
        $waResult = Process::path(base_path())
            ->env($processEnv)
            ->timeout(900)
            ->run($waCommand);
        $waExit = $waResult->exitCode() ?? -1;
        $waOk = $waResult->successful();
        $waOutput = trim($waResult->output() . "\n" . $waResult->errorOutput());
        $this->step(
            $timeline,
            $postId,
            "[WA] END: ok={$this->boolText($waOk)}, exit={$waExit}, stdout=" . strlen($waResult->output()) . "b, stderr=" . strlen($waResult->errorOutput()) . "b"
        );

        $totalElapsed = round(microtime(true) - $startedAt, 1);
        $this->step($timeline, $postId, "SEQUENTIAL TOTAL elapsed={$totalElapsed}s");

        $timeline[] = "=== VK STDOUT/STDERR ===";
        $timeline[] = $this->renderLogBody($vkCommand, $vkResult);
        $timeline[] = "=== WHATSAPP DESKTOP STDOUT/STDERR ===";
        $timeline[] = $this->renderLogBody($waCommand, $waResult);

        // Обновляем платформенные статусы независимо
        $this->queueService->setPlatformMeta($postId, 'vk', $vkConsideredOk ? [
            'status' => 'verified',
            'sent_at' => now()->toIso8601String(),
            'last_error' => null,
            'last_attempt_at' => $attemptedAt,
        ] : [
            'status' => 'failed',
            'last_error' => '[VK] ' . $this->extractErrorMessage($vkResult, $vkOutput),
            'last_attempt_at' => $attemptedAt,
        ]);

        $this->queueService->setPlatformMeta($postId, 'whatsapp', $waOk ? [
            'status' => 'verified',
            'sent_at' => now()->toIso8601String(),
            'last_error' => null,
            'last_attempt_at' => now()->toIso8601String(),
        ] : [
            'status' => 'failed',
            'last_error' => '[WhatsApp] ' . $this->extractErrorMessage($waResult, $waOutput),
            'last_attempt_at' => now()->toIso8601String(),
        ]);

        $fullOutput = trim(implode("\n\n", array_filter([$vkOutput, $waOutput])));
        $logFile = $this->writeRawPostLog($postId, implode("\n", $timeline));

        // Финальный статус: успешно если ОБА удались (VK хотя бы submitted, WA exit=0)
        if ($vkConsideredOk && $waOk) {
            $this->step($timeline, $postId, "============ DONE: VK + WA OK (sequential) ============");
            $this->queueService->markVerified($postId, [
                'last_attempt_at' => $attemptedAt,
                'last_check_at' => now()->toIso8601String(),
                'last_log_file' => basename($logFile),
                'last_output' => $fullOutput,
            ]);

            return [
                'ok' => true,
                'status' => 'verified',
                'log_file' => basename($logFile),
                'output' => trim($vkResult->output() . "\n" . $waResult->output()),
                'error_output' => trim($vkResult->errorOutput() . "\n" . $waResult->errorOutput()),
            ];
        }

        // Хотя бы одна платформа упала — собираем ошибку
        $errors = [];
        if (!$vkConsideredOk) {
            $errors[] = '[VK] ' . $this->extractErrorMessage($vkResult, $vkOutput);
        }
        if (!$waOk) {
            $errors[] = '[WhatsApp] ' . $this->extractErrorMessage($waResult, $waOutput);
        }
        $error = implode(' | ', $errors);
        $this->step($timeline, $postId, "FAIL ({$error})");

        $this->queueService->markFailed($postId, $error, [
            'last_attempt_at' => $attemptedAt,
            'last_log_file' => basename($logFile),
            'last_output' => $fullOutput,
            'publish_attempts' => $attempts,
        ]);

        return [
            'ok' => false,
            'status' => 'failed',
            'error' => $error,
            'log_file' => basename($logFile),
            'output' => trim($vkResult->output() . "\n" . $waResult->output()),
            'error_output' => trim($vkResult->errorOutput() . "\n" . $waResult->errorOutput()),
        ];
    }

    protected function boolText(bool $v): string
    {
        return $v ? 'yes' : 'no';
    }

    public function publishPending(int $limit = 10, bool $includeFailed = true): array
    {
        $posts = array_slice($this->queueService->getPendingPosts($includeFailed), 0, max(1, $limit));
        $results = [];
        $published = 0;
        $failed = 0;

        foreach ($posts as $post) {
            $result = $this->publishPost($post['id']);
            $results[] = [
                'post_id' => $post['id'],
                'tg_url' => $post['tg_url'] ?? null,
                'title' => Str::limit($post['text'] ?? '', 80),
                'result' => $result,
            ];

            if ($result['ok'] ?? false) {
                $published++;
            } else {
                $failed++;
            }
        }

        return [
            'ok' => $failed === 0,
            'total' => count($posts),
            'published' => $published,
            'failed' => $failed,
            'results' => $results,
        ];
    }

    public function verifyPost(string $postId): array
    {
        $post = $this->queueService->findPost($postId);
        if (!$post) {
            return [
                'ok' => false,
                'error' => 'Пост не найден в локальной очереди.',
            ];
        }

        if (empty($post['tg_url'])) {
            return [
                'ok' => false,
                'error' => 'У поста нет Telegram URL для проверки.',
            ];
        }

        $checkedAt = now()->toIso8601String();
        $processEnv = $this->configService->buildProcessEnv();
        $vkCommand = $this->buildScriptCommand('scripts/vk-live-publish.mjs', [
            '--tg-url=' . $post['tg_url'],
            '--verify-only',
            '--channel-url-fragment=' . ($this->configService->getConfig()['vk_channel_url_fragment'] ?? 'vk.com/im/channels/-237047880'),
        ], $processEnv);

        $vkResult = Process::path(base_path())
            ->env($processEnv)
            ->timeout(180)
            ->run($vkCommand);

        $timeline = [];
        $timeline[] = '=== VK VERIFY ===';
        $timeline[] = $this->renderLogBody($vkCommand, $vkResult);
        $vkOutput = trim($vkResult->output() . "\n" . $vkResult->errorOutput());

        if (!$vkResult->successful()) {
            $error = '[VK verify] ' . $this->extractErrorMessage($vkResult, $vkOutput);
            $logFile = $this->writeRawPostLog($postId . '__verify', implode("\n\n", $timeline));
            $this->queueService->setPlatformMeta($postId, 'vk', [
                'last_check_at' => $checkedAt,
                'last_error' => $error,
            ]);
            $this->queueService->updatePost($postId, [
                'last_check_at' => $checkedAt,
                'last_log_file' => basename($logFile),
                'last_output' => $vkOutput,
                'last_error' => $error,
            ]);

            return [
                'ok' => false,
                'status' => $post['status'] ?? 'failed',
                'error' => $error,
                'log_file' => basename($logFile),
                'output' => trim($vkResult->output()),
                'error_output' => trim($vkResult->errorOutput()),
            ];
        }

        $this->queueService->setPlatformMeta($postId, 'vk', [
            'status' => 'verified',
            'last_check_at' => $checkedAt,
            'last_error' => null,
        ]);

        $waScript = $this->isServerPublishFlow()
            ? 'scripts/wa-live-publish.mjs'
            : 'scripts/wa-desktop-publish.mjs';
        $waCommand = $this->buildScriptCommand($waScript, [
            '--tg-url=' . $post['tg_url'],
            '--verify-only',
        ], $processEnv);

        $waResult = Process::path(base_path())
            ->env($processEnv)
            ->timeout(180)
            ->run($waCommand);

        $timeline[] = '=== WHATSAPP DESKTOP VERIFY ===';
        $timeline[] = $this->renderLogBody($waCommand, $waResult);
        $waOutput = trim($waResult->output() . "\n" . $waResult->errorOutput());
        $fullOutput = trim(implode("\n\n", array_filter([$vkOutput, $waOutput])));
        $logFile = $this->writeRawPostLog($postId . '__verify', implode("\n\n", $timeline));

        if (!$waResult->successful()) {
            $error = '[WhatsApp verify] ' . $this->extractErrorMessage($waResult, $waOutput);
            $this->queueService->setPlatformMeta($postId, 'whatsapp', [
                'last_check_at' => $checkedAt,
                'last_error' => $error,
            ]);
            $this->queueService->updatePost($postId, [
                'last_check_at' => $checkedAt,
                'last_log_file' => basename($logFile),
                'last_output' => $fullOutput,
                'last_error' => $error,
            ]);

            return [
                'ok' => false,
                'status' => $post['status'] ?? 'failed',
                'error' => $error,
                'log_file' => basename($logFile),
                'output' => trim($vkResult->output() . "\n" . $waResult->output()),
                'error_output' => trim($vkResult->errorOutput() . "\n" . $waResult->errorOutput()),
            ];
        }

        $this->queueService->setPlatformMeta($postId, 'whatsapp', [
            'status' => 'verified',
            'last_check_at' => $checkedAt,
            'last_error' => null,
        ]);
        $this->queueService->markVerified($postId, [
            'last_check_at' => $checkedAt,
            'last_log_file' => basename($logFile),
            'last_output' => $fullOutput,
        ]);

        return [
            'ok' => true,
            'status' => 'verified',
            'log_file' => basename($logFile),
            'output' => trim($vkResult->output() . "\n" . $waResult->output()),
            'error_output' => trim($vkResult->errorOutput() . "\n" . $waResult->errorOutput()),
        ];
    }

    public function verifyPending(int $limit = 10): array
    {
        $posts = array_slice(array_values(array_filter(
            $this->queueService->getQueue(),
            fn (array $post) => in_array($post['status'] ?? 'pending', ['pending', 'publishing', 'failed'], true)
        )), 0, max(1, $limit));

        $results = [];
        $verified = 0;
        $failed = 0;

        foreach ($posts as $post) {
            $result = $this->verifyPost($post['id']);
            $results[] = [
                'post_id' => $post['id'],
                'tg_url' => $post['tg_url'] ?? null,
                'title' => Str::limit($post['text'] ?? '', 80),
                'result' => $result,
            ];

            if ($result['ok'] ?? false) {
                $verified++;
            } else {
                $failed++;
            }
        }

        return [
            'ok' => $failed === 0,
            'total' => count($posts),
            'verified' => $verified,
            'failed' => $failed,
            'results' => $results,
        ];
    }

    public function readLog(?string $fileName): ?string
    {
        if (!$fileName) {
            return null;
        }

        $safeName = basename($fileName);
        $path = $this->logsDir . DIRECTORY_SEPARATOR . $safeName;

        if (!is_file($path)) {
            return null;
        }

        return file_get_contents($path) ?: null;
    }

    protected function writeGeneralLog(string $prefix, array $command, ProcessResult $result): string
    {
        $fileName = sprintf(
            '%s__%s.log',
            $prefix,
            now()->format('Ymd_His')
        );

        $path = $this->logsDir . DIRECTORY_SEPARATOR . $fileName;
        file_put_contents($path, $this->renderLogBody($command, $result));

        return $path;
    }

    protected function writePostLog(string $postId, array $command, ProcessResult $result): string
    {
        $fileName = sprintf(
            '%s__%s.log',
            Str::slug($postId, '_'),
            now()->format('Ymd_His')
        );

        $path = $this->logsDir . DIRECTORY_SEPARATOR . $fileName;
        file_put_contents($path, $this->renderLogBody($command, $result));

        return $path;
    }

    protected function writeRawPostLog(string $postId, string $contents): string
    {
        $fileName = sprintf(
            '%s__%s.log',
            Str::slug($postId, '_'),
            now()->format('Ymd_His')
        );

        $path = $this->logsDir . DIRECTORY_SEPARATOR . $fileName;
        file_put_contents($path, trim($contents) . "\n");

        return $path;
    }

    protected function renderLogBody(array $command, ProcessResult $result): string
    {
        return implode("\n", [
            'Timestamp: ' . now()->toIso8601String(),
            'Command: ' . $this->stringifyCommand($command),
            'Successful: ' . ($result->successful() ? 'yes' : 'no'),
            'Exit code: ' . ($result->exitCode() ?? 'n/a'),
            '',
            '--- STDOUT ---',
            trim($result->output()) ?: '[empty]',
            '',
            '--- STDERR ---',
            trim($result->errorOutput()) ?: '[empty]',
            '',
        ]);
    }

    protected function extractErrorMessage(ProcessResult $result, string $combinedOutput): string
    {
        $stderr = trim($result->errorOutput());
        if ($stderr !== '') {
            return Str::limit($stderr, 500);
        }

        $stdout = trim($result->output());
        if ($stdout !== '') {
            return Str::limit($stdout, 500);
        }

        if ($combinedOutput !== '') {
            return Str::limit($combinedOutput, 500);
        }

        return 'Публикация завершилась ошибкой без подробного сообщения.';
    }

    protected function stringifyCommand(array $command): string
    {
        return implode(' ', array_map(fn (string $part) => escapeshellarg($part), $command));
    }
}
