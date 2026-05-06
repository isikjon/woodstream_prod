<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class LocalVkAutomationService
{
    public const MIN_INTERVAL_SECONDS = 5;
    public const DEFAULT_INTERVAL_SECONDS = 10;

    protected string $dir;
    protected string $settingsFile;
    protected string $runtimeFile;
    protected string $pidFile;
    protected string $logFile;
    protected string $launchctlLabel;

    public function __construct()
    {
        $this->dir = storage_path('app/local-vk-automation');
        $this->settingsFile = $this->dir . '/settings.json';
        $this->runtimeFile = $this->dir . '/runtime.json';
        $this->pidFile = $this->dir . '/worker.pid';
        $this->logFile = '/tmp/woodstream-local-vk-automation.log';
        $this->launchctlLabel = 'com.woodstream.local-vk-automation';

        File::ensureDirectoryExists($this->dir, 0755);
        if (!is_file($this->logFile)) {
            @touch($this->logFile);
        }

        if (!is_file($this->settingsFile)) {
            $this->writeJson($this->settingsFile, $this->defaultSettings());
        }

        if (!is_file($this->runtimeFile)) {
            $this->writeJson($this->runtimeFile, $this->defaultRuntime());
        }
    }

    public function defaultSettings(): array
    {
        return [
            'auto_sync_enabled' => false,
            'auto_publish_enabled' => false,
            'interval_seconds' => self::DEFAULT_INTERVAL_SECONDS,
            'channel' => 'woodstream',
            'sync_limit' => 20,
            'publish_limit' => 10,
            'method' => 'auto',
            'updated_at' => null,
        ];
    }

    public function defaultRuntime(): array
    {
        return [
            'last_tick_at' => null,
            'last_sync_at' => null,
            'last_sync_ok' => null,
            'last_publish_at' => null,
            'last_publish_ok' => null,
            'last_error' => null,
            'last_summary' => null,
        ];
    }

    public function getSettings(): array
    {
        return $this->normalizeSettings($this->readJson($this->settingsFile, $this->defaultSettings()));
    }

    public function updateSettings(array $changes): array
    {
        $settings = array_merge($this->getSettings(), $changes);
        $settings = $this->normalizeSettings($settings);
        $settings['updated_at'] = now()->toIso8601String();

        $this->writeJson($this->settingsFile, $settings);
        $this->reconcileWorker();

        return $this->getStatus();
    }

    public function getRuntime(): array
    {
        return array_merge($this->defaultRuntime(), $this->readJson($this->runtimeFile, $this->defaultRuntime()));
    }

    public function updateRuntime(array $changes): array
    {
        $runtime = array_merge($this->getRuntime(), $changes);
        $this->writeJson($this->runtimeFile, $runtime);

        return $runtime;
    }

    public function getStatus(): array
    {
        $running = $this->isWorkerRunning();

        return [
            'settings' => $this->getSettings(),
            'runtime' => $this->getRuntime(),
            'worker' => [
                'running' => $running,
                'pid' => $running ? $this->readPid() : null,
                'log_file' => $this->logFile,
            ],
        ];
    }

    public function shouldRunWorker(?array $settings = null): bool
    {
        $settings ??= $this->getSettings();

        return (bool) ($settings['auto_sync_enabled'] || $settings['auto_publish_enabled']);
    }

    public function reconcileWorker(): array
    {
        $settings = $this->getSettings();

        if ($this->shouldRunWorker($settings)) {
            $this->ensureWorkerRunning();
        } else {
            $this->stopWorker();
        }

        return $this->getStatus();
    }

    public function ensureWorkerRunning(): void
    {
        if ($this->isWorkerRunning()) {
            return;
        }

        $this->stopWorker();
        @unlink($this->pidFile);

        $interval = max(self::MIN_INTERVAL_SECONDS, (int) ($this->getSettings()['interval_seconds'] ?? self::DEFAULT_INTERVAL_SECONDS));
        $workerCommand = sprintf(
            'cd %s && while true; do %s artisan local-vk:tick; sleep %d; done',
            escapeshellarg(base_path()),
            escapeshellarg(PHP_BINARY),
            $interval,
        );

        $result = Process::run([
            'launchctl',
            'submit',
            '-l',
            $this->launchctlLabel,
            '-o',
            $this->logFile,
            '-e',
            $this->logFile,
            '--',
            '/bin/sh',
            '-lc',
            $workerCommand,
        ]);

        if (!$result->successful()) {
            throw new \RuntimeException('Не удалось запустить launchctl worker: ' . trim($result->errorOutput() ?: $result->output()));
        }

        usleep(800_000);

        $pid = $this->readPid();
        if ($pid <= 0) {
            throw new \RuntimeException('launchctl worker не поднялся после запуска.');
        }

        file_put_contents($this->pidFile, (string) $pid, LOCK_EX);
    }

    public function stopWorker(): void
    {
        Process::run([
            'launchctl',
            'remove',
            $this->launchctlLabel,
        ]);

        @unlink($this->pidFile);
    }

    public function tick(LocalVkPublisherService $publisherService): array
    {
        $settings = $this->getSettings();
        $config = app(LocalVkConfigService::class)->getConfig();
        $summary = [];

        $this->updateRuntime([
            'last_tick_at' => now()->toIso8601String(),
        ]);

        if ($settings['auto_sync_enabled']) {
            $syncResult = $publisherService->syncFromTelegram(
                $config['telegram_channel'] ?? $settings['channel'],
                (int) $settings['sync_limit'],
                $settings['method'],
            );

            $summary['sync'] = $syncResult;
            $this->updateRuntime([
                'last_sync_at' => now()->toIso8601String(),
                'last_sync_ok' => (bool) ($syncResult['ok'] ?? false),
                'last_error' => ($syncResult['ok'] ?? false) ? null : ($syncResult['error_output'] ?? $syncResult['output'] ?? 'Telegram sync failed'),
            ]);
        }

        if ($settings['auto_publish_enabled']) {
            $publishResult = $publisherService->publishPending(
                (int) $settings['publish_limit'],
                false,
            );

            $summary['publish'] = $publishResult;
            $this->updateRuntime([
                'last_publish_at' => now()->toIso8601String(),
                'last_publish_ok' => (bool) ($publishResult['ok'] ?? false),
                'last_error' => ($publishResult['ok'] ?? false) ? null : ($publishResult['error'] ?? 'Auto publish failed'),
            ]);
        }

        $this->updateRuntime([
            'last_summary' => $this->buildSummary($summary),
        ]);

        return $summary;
    }

    protected function buildSummary(array $summary): string
    {
        $parts = [];

        if (isset($summary['sync'])) {
            $parts[] = 'sync=' . (($summary['sync']['ok'] ?? false) ? 'ok' : 'fail');
        }

        if (isset($summary['publish'])) {
            $parts[] = sprintf(
                'publish(total=%d, ok=%d, fail=%d)',
                (int) ($summary['publish']['total'] ?? 0),
                (int) ($summary['publish']['published'] ?? 0),
                (int) ($summary['publish']['failed'] ?? 0),
            );
        }

        return implode(' | ', $parts);
    }

    protected function normalizeSettings(array $settings): array
    {
        $normalized = array_merge($this->defaultSettings(), $settings);
        $normalized['auto_sync_enabled'] = (bool) $normalized['auto_sync_enabled'];
        $normalized['auto_publish_enabled'] = (bool) $normalized['auto_publish_enabled'];
        $normalized['interval_seconds'] = max(self::MIN_INTERVAL_SECONDS, (int) $normalized['interval_seconds']);
        $normalized['sync_limit'] = max(1, (int) $normalized['sync_limit']);
        $normalized['publish_limit'] = max(1, (int) $normalized['publish_limit']);
        $normalized['channel'] = trim((string) $normalized['channel']) ?: 'woodstream';
        $normalized['method'] = in_array($normalized['method'], ['auto', 'api', 'scrape'], true)
            ? $normalized['method']
            : 'auto';

        // Автопостинг без автосинхронизации для новых постов бессмысленен.
        if ($normalized['auto_publish_enabled']) {
            $normalized['auto_sync_enabled'] = true;
        }

        if (!$normalized['auto_sync_enabled']) {
            $normalized['auto_publish_enabled'] = false;
        }

        return $normalized;
    }

    protected function readPid(): ?int
    {
        $command = sprintf(
            'launchctl list | awk \'$3 == "%s" { print $1 }\'',
            addslashes($this->launchctlLabel),
        );

        $result = Process::run(['sh', '-lc', $command]);
        if (!$result->successful()) {
            return null;
        }

        $pid = trim($result->output());
        if ($pid === '' || $pid === '-') {
            return null;
        }

        $value = (int) $pid;

        return $value > 0 ? $value : null;
    }

    protected function isWorkerRunning(): bool
    {
        return $this->readPid() !== null;
    }

    protected function readJson(string $path, array $fallback): array
    {
        if (!is_file($path)) {
            return $fallback;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        return is_array($decoded) ? $decoded : $fallback;
    }

    protected function writeJson(string $path, array $payload): void
    {
        file_put_contents($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
}
