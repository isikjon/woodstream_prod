<?php

namespace Tests\Feature;

use App\Services\TgQueueService;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TgQueuePostArtifactsTest extends TestCase
{
    protected string $testStoragePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testStoragePath = base_path('tests/tmp/storage-tg-queue-artifacts');
        File::deleteDirectory($this->testStoragePath);
        File::ensureDirectoryExists($this->testStoragePath);

        $this->app->useStoragePath($this->testStoragePath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->testStoragePath);
        parent::tearDown();
    }

    public function test_each_queued_post_gets_its_own_server_folder_with_text_and_media(): void
    {
        $service = app(TgQueueService::class);
        $postId = 'tg_woodstream_616340_artifact_test';

        $sourceRelativeImage = 'seed/source-image.jpg';
        $sourceAbsoluteImage = storage_path('app/tg-queue/images/' . $sourceRelativeImage);
        File::ensureDirectoryExists(dirname($sourceAbsoluteImage));
        file_put_contents($sourceAbsoluteImage, 'fake-jpeg-binary');

        $service->addPostDirect(
            616340,
            'woodstream',
            "Тестовый текст\nВторая строка",
            [$sourceRelativeImage],
            $postId
        );

        $post = $service->findPost($postId);
        $this->assertNotNull($post);
        $this->assertSame('posts/' . $postId, $post['post_dir']);
        $this->assertSame('posts/' . $postId . '/text.txt', $post['text_file']);
        $this->assertSame('posts/' . $postId . '/post.json', $post['meta_file']);

        $postDir = storage_path('app/tg-queue/posts/' . $postId);
        $this->assertFileExists($postDir . '/text.txt');
        $this->assertSame("Тестовый текст\nВторая строка", file_get_contents($postDir . '/text.txt'));
        $this->assertFileExists($postDir . '/media/01-source-image.jpg');

        $meta = json_decode((string) file_get_contents($postDir . '/post.json'), true);
        $this->assertIsArray($meta);
        $this->assertSame($postId, $meta['id'] ?? null);
        $this->assertSame("Тестовый текст\nВторая строка", $meta['text'] ?? null);
    }
}
