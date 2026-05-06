<?php

namespace App\Http\Controllers;

use App\Services\LocalVkPublisherService;
use App\Services\LocalVkAutomationService;
use App\Services\LocalVkConfigService;
use App\Services\LocalVkPreflightService;
use App\Services\TgQueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocalVkPublisherController extends Controller
{
    public function __construct(
        protected TgQueueService $queueService,
        protected LocalVkPublisherService $publisherService,
        protected LocalVkAutomationService $automationService,
        protected LocalVkConfigService $configService,
        protected LocalVkPreflightService $preflightService,
    ) {
    }

    public function index()
    {
        $this->ensureEnabled();

        return view('local-vk-publisher', [
            'publisherConfig' => $this->configService->getConfig(),
            'automationStatus' => $this->getAutomationStatus(),
            'preflightStatus' => $this->preflightService->getStatus(),
        ]);
    }

    public function queue(): JsonResponse
    {
        $this->ensureEnabled();

        $posts = collect($this->queueService->getQueue())
            ->sortByDesc('created_at')
            ->values()
            ->map(function (array $post) {
                return [
                    'id' => $post['id'],
                    'tg_message_id' => $post['tg_message_id'] ?? null,
                    'tg_channel' => $post['tg_channel'] ?? null,
                    'tg_url' => $post['tg_url'] ?? null,
                    'media_group_id' => $post['media_group_id'] ?? null,
                    'text' => $post['text'] ?? '',
                    'images' => $post['images'] ?? [],
                    'post_dir' => $post['post_dir'] ?? null,
                    'text_file' => $post['text_file'] ?? null,
                    'meta_file' => $post['meta_file'] ?? null,
                    'status' => $post['status'] ?? 'pending',
                    'platforms' => $post['platforms'] ?? [],
                    'created_at' => $post['created_at'] ?? null,
                    'sent_at' => $post['sent_at'] ?? null,
                    'publish_attempts' => (int) ($post['publish_attempts'] ?? 0),
                    'last_attempt_at' => $post['last_attempt_at'] ?? null,
                    'last_check_at' => $post['last_check_at'] ?? null,
                    'last_error' => $post['last_error'] ?? null,
                    'last_log_file' => $post['last_log_file'] ?? null,
                    'last_output' => $post['last_output'] ?? null,
                    'image_urls' => array_map(
                        fn (string $image, int $index) => route('local.vk-publisher.image', ['id' => $post['id'], 'idx' => $index]),
                        $post['images'] ?? [],
                        array_keys($post['images'] ?? [])
                    ),
                ];
            });

        return response()->json([
            'ok' => true,
            'stats' => [
                'total' => $posts->count(),
                'pending' => $posts->where('status', 'pending')->count(),
                'publishing' => $posts->where('status', 'publishing')->count(),
                'verified' => $posts->where('status', 'verified')->count(),
                'failed' => $posts->where('status', 'failed')->count(),
                'skipped' => $posts->where('status', 'skipped')->count(),
                'vk_verified' => $posts->filter(fn ($post) => ($post['platforms']['vk']['status'] ?? null) === 'verified')->count(),
                'wa_verified' => $posts->filter(fn ($post) => ($post['platforms']['whatsapp']['status'] ?? null) === 'verified')->count(),
            ],
            'posts' => $posts->all(),
        ]);
    }

    public function automationStatus(): JsonResponse
    {
        $this->ensureEnabled();

        return response()->json([
            'ok' => true,
            'status' => $this->getAutomationStatus(),
        ]);
    }

    public function configStatus(): JsonResponse
    {
        $this->ensureEnabled();

        return response()->json([
            'ok' => true,
            'config' => $this->configService->getConfig(),
        ]);
    }

    public function preflightStatus(): JsonResponse
    {
        $this->ensureEnabled();

        return response()->json([
            'ok' => true,
            'status' => $this->preflightService->getStatus(),
        ]);
    }

    public function updateConfig(Request $request): JsonResponse
    {
        $this->ensureEnabled();

        $payload = $request->validate([
            'telegram_channel' => ['required', 'string', 'max:255'],
            'telegram_post_bot_token' => ['required', 'string', 'max:255'],
            'telegram_fetch_chat_id' => ['required', 'string', 'max:255'],
            'vk_channel_url_fragment' => ['required', 'string', 'max:255'],
            'whatsapp_chat_name' => ['required', 'string', 'max:255'],
        ]);

        $config = $this->configService->updateConfig($payload);

        return response()->json([
            'ok' => true,
            'config' => $config,
        ]);
    }

    public function preflightAction(Request $request): JsonResponse
    {
        $this->ensureEnabled();

        $payload = $request->validate([
            'action' => ['required', 'string', 'max:64'],
        ]);

        try {
            return response()->json($this->preflightService->performAction($payload['action']));
        } catch (\Throwable $exception) {
            return response()->json([
                'ok' => false,
                'error' => $exception->getMessage(),
                'status' => $this->preflightService->getStatus(),
            ], 422);
        }
    }

    public function updateAutomation(Request $request): JsonResponse
    {
        $this->ensureEnabled();

        $payload = $request->validate([
            'auto_sync_enabled' => ['nullable', 'boolean'],
            'auto_publish_enabled' => ['nullable', 'boolean'],
            'interval_seconds' => ['nullable', 'integer', 'min:5', 'max:3600'],
        ]);

        $status = $this->automationService->updateSettings($payload);

        return response()->json([
            'ok' => true,
            'status' => $status,
        ]);
    }

    public function sync(Request $request): JsonResponse
    {
        $this->ensureEnabled();

        $result = $this->publisherService->syncFromTelegram(
            $request->string('channel', 'woodstream')->toString(),
            max(1, min(100, $request->integer('limit', 20))),
            $request->string('method', 'scrape')->toString()
        );

        return response()->json($result);
    }

    public function publish(string $id): JsonResponse
    {
        $this->ensureEnabled();

        $result = $this->publisherService->publishPost($id);

        return response()->json($result);
    }

    public function reset(string $id): JsonResponse
    {
        $this->ensureEnabled();

        $post = $this->queueService->resetPostStatus($id);
        if (!$post) {
            return response()->json([
                'ok' => false,
                'error' => 'Пост не найден в локальной очереди.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'updated' => 1,
            'post_id' => $id,
            'status' => $post['status'] ?? 'pending',
        ]);
    }

    public function resetStatuses(Request $request): JsonResponse
    {
        $this->ensureEnabled();

        $ids = collect($request->input('ids', []))
            ->filter(fn ($value) => is_string($value) && $value !== '')
            ->values()
            ->all();

        $updated = $this->queueService->resetStatuses($ids ?: null);

        return response()->json([
            'ok' => true,
            'updated' => $updated,
            'scope' => $ids ? 'selected' : 'all',
        ]);
    }

    public function publishPending(Request $request): JsonResponse
    {
        $this->ensureEnabled();

        $result = $this->publisherService->publishPending(
            max(1, min(50, $request->integer('limit', 10)))
        );

        return response()->json($result);
    }

    public function verify(string $id): JsonResponse
    {
        $this->ensureEnabled();

        $result = $this->publisherService->verifyPost($id);

        return response()->json($result);
    }

    public function verifyPending(Request $request): JsonResponse
    {
        $this->ensureEnabled();

        $result = $this->publisherService->verifyPending(
            max(1, min(50, $request->integer('limit', 10)))
        );

        return response()->json($result);
    }

    public function image(string $id, int $idx)
    {
        $this->ensureEnabled();

        $path = $this->queueService->getImagePathById($id, $idx);
        abort_unless($path && is_file($path), 404);

        return response()->file($path);
    }

    public function log(string $id): JsonResponse
    {
        $this->ensureEnabled();

        $post = $this->queueService->findPost($id);
        if (!$post) {
            return response()->json(['ok' => false, 'error' => 'Пост не найден.'], 404);
        }

        $contents = $this->publisherService->readLog($post['last_log_file'] ?? null);

        return response()->json([
            'ok' => true,
            'log_file' => $post['last_log_file'] ?? null,
            'contents' => $contents,
        ]);
    }

    protected function ensureEnabled(): void
    {
        abort_unless(
            app()->environment(['local', 'testing']) || filter_var(env('LOCAL_VK_PUBLISHER_ENABLED', false), FILTER_VALIDATE_BOOL),
            403
        );
    }

    protected function getAutomationStatus(): array
    {
        $status = $this->automationService->getStatus();
        $settings = $status['settings'] ?? [];
        $running = (bool) ($status['worker']['running'] ?? false);

        if (($settings['auto_sync_enabled'] ?? false) || ($settings['auto_publish_enabled'] ?? false)) {
            if (!$running) {
                $status = $this->automationService->reconcileWorker();
            }
        }

        return $status;
    }
}
