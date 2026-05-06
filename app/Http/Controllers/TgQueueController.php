<?php

namespace App\Http\Controllers;

use App\Services\TgQueueService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * API для очереди постов Telegram → VK
 *
 * Endpoints:
 *   GET    /api/tg-queue                   — список ожидающих постов с URL картинок
 *   POST   /api/tg-queue/{id}/mark-sent    — пометить как отправленный в VK
 *   POST   /api/tg-queue/{id}/skip         — пропустить пост
 *   DELETE /api/tg-queue/{id}              — удалить пост и файлы
 *   GET    /api/tg-queue/image/{id}/{idx}  — получить изображение поста
 *
 * Защита: секрет передаётся через X-Queue-Secret заголовок или ?secret=
 */
class TgQueueController extends Controller
{
    protected TgQueueService $queue;
    protected string $secret;

    public function __construct(TgQueueService $queue)
    {
        $this->queue  = $queue;
        $this->secret = (string) env('TG_QUEUE_SECRET', '');
    }

    // ─── CORS + Auth middleware ────────────────────────────────────────────────

    protected function corsHeaders(): array
    {
        return [
            'Access-Control-Allow-Origin'      => '*',
            'Access-Control-Allow-Methods'     => 'GET, POST, DELETE, OPTIONS',
            'Access-Control-Allow-Headers'     => 'Content-Type, X-Queue-Secret',
            'Access-Control-Allow-Credentials' => 'false',
        ];
    }

    protected function jsonWithCors(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->withHeaders($this->corsHeaders());
    }

    protected function checkAuth(Request $request): bool
    {
        if ($this->secret === '') {
            return false;
        }

        $provided = $request->header('X-Queue-Secret')
            ?? $request->query('secret')
            ?? '';

        return hash_equals($this->secret, $provided);
    }

    // OPTIONS preflight
    public function options(): Response
    {
        return response('', 204)->withHeaders($this->corsHeaders());
    }

    // ─── GET /api/tg-queue ────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        if (!$this->checkAuth($request)) {
            return $this->jsonWithCors(['error' => 'Unauthorized'], 401);
        }

        $all     = $request->boolean('all', false);
        $posts   = $all ? $this->queue->getQueue() : $this->queue->getPendingPosts();

        // Добавляем URL картинок
        $baseUrl = rtrim(config('app.url'), '/');
        $posts   = array_map(function ($post) use ($baseUrl, $request) {
            $secret = $request->query('secret') ?? $request->header('X-Queue-Secret', '');
            $post['image_urls'] = array_map(
                fn($img, $idx) => "{$baseUrl}/api/tg-queue/image/{$post['id']}/{$idx}?secret={$secret}",
                $post['images'],
                array_keys($post['images'])
            );
            return $post;
        }, $posts);

        return $this->jsonWithCors([
            'ok'      => true,
            'count'   => count($posts),
            'posts'   => array_values($posts),
        ]);
    }

    // ─── POST /api/tg-queue/{id}/mark-sent ───────────────────────────────────

    public function markSent(Request $request, string $id): JsonResponse
    {
        if (!$this->checkAuth($request)) {
            return $this->jsonWithCors(['error' => 'Unauthorized'], 401);
        }

        $ok = $this->queue->markSent($id);
        Log::info("[TgQueue API] markSent: {$id}, ok=" . ($ok ? 'true' : 'false'));

        return $this->jsonWithCors(['ok' => $ok]);
    }

    // ─── POST /api/tg-queue/{id}/skip ────────────────────────────────────────

    public function skip(Request $request, string $id): JsonResponse
    {
        if (!$this->checkAuth($request)) {
            return $this->jsonWithCors(['error' => 'Unauthorized'], 401);
        }

        $ok = $this->queue->markSkipped($id);
        return $this->jsonWithCors(['ok' => $ok]);
    }

    // ─── DELETE /api/tg-queue/{id} ────────────────────────────────────────────

    public function destroy(Request $request, string $id): JsonResponse
    {
        if (!$this->checkAuth($request)) {
            return $this->jsonWithCors(['error' => 'Unauthorized'], 401);
        }

        $ok = $this->queue->deletePost($id);
        Log::info("[TgQueue API] delete: {$id}");

        return $this->jsonWithCors(['ok' => $ok]);
    }

    // ─── GET /api/tg-queue/image/{id}/{idx} ──────────────────────────────────

    public function image(Request $request, string $id, int $idx): Response|JsonResponse
    {
        if (!$this->checkAuth($request)) {
            return $this->jsonWithCors(['error' => 'Unauthorized'], 401);
        }

        $path = $this->queue->getImagePathById($id, $idx);

        if (!$path) {
            return response('Image not found', 404)->withHeaders($this->corsHeaders());
        }

        $mime = mime_content_type($path) ?: 'image/jpeg';

        return response(file_get_contents($path), 200, array_merge($this->corsHeaders(), [
            'Content-Type'  => $mime,
            'Cache-Control' => 'public, max-age=3600',
        ]));
    }

    // ─── POST /api/tg-queue/{id}/refetch ─────────────────────────────────────

    public function refetch(Request $request, string $id): JsonResponse
    {
        if (!$this->checkAuth($request)) {
            return $this->jsonWithCors(['error' => 'Unauthorized'], 401);
        }

        $result = $this->queue->refetchImages($id);
        Log::info("[TgQueue API] refetch: {$id}", $result);

        // Возвращаем обновлённые URL картинок
        if ($result['ok']) {
            $baseUrl = rtrim(config('app.url'), '/');
            $secret  = $request->query('secret') ?? $request->header('X-Queue-Secret', '');

            $posts = $this->queue->getQueue();
            foreach ($posts as $post) {
                if ($post['id'] === $id) {
                    $result['image_urls'] = array_map(
                        fn($img, $idx) => "{$baseUrl}/api/tg-queue/image/{$id}/{$idx}?secret={$secret}",
                        $post['images'],
                        array_keys($post['images'])
                    );
                    break;
                }
            }
        }

        return $this->jsonWithCors($result);
    }

    // ─── POST /api/tg-queue/refetch-all ──────────────────────────────────────

    public function refetchAll(Request $request): JsonResponse
    {
        if (!$this->checkAuth($request)) {
            return $this->jsonWithCors(['error' => 'Unauthorized'], 401);
        }

        $pending = $this->queue->getPendingPosts();
        $noImages = array_filter($pending, fn($p) => empty($p['images']));

        $total = count($noImages);
        $fixed = 0;

        foreach ($noImages as $post) {
            $r = $this->queue->refetchImages($post['id']);
            if ($r['ok']) $fixed++;
            usleep(500000); // 0.5с пауза между запросами к t.me
        }

        return $this->jsonWithCors([
            'ok'    => true,
            'total' => $total,
            'fixed' => $fixed,
        ]);
    }

    // ─── GET /api/tg-queue/stats ─────────────────────────────────────────────

    public function stats(Request $request): JsonResponse
    {
        if (!$this->checkAuth($request)) {
            return $this->jsonWithCors(['error' => 'Unauthorized'], 401);
        }

        $all     = $this->queue->getQueue();
        $byStatus = array_count_values(array_column($all, 'status'));

        return $this->jsonWithCors([
            'ok'      => true,
            'total'   => count($all),
            'pending' => $byStatus['pending']  ?? 0,
            'sent'    => $byStatus['sent']     ?? 0,
            'skipped' => $byStatus['skipped']  ?? 0,
        ]);
    }
}
