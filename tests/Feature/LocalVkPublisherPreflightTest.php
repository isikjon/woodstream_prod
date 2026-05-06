<?php

namespace Tests\Feature;

use App\Services\LocalVkPreflightService;
use Illuminate\Support\Facades\File;
use Mockery\MockInterface;
use Tests\TestCase;

class LocalVkPublisherPreflightTest extends TestCase
{
    protected string $testStoragePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testStoragePath = base_path('tests/tmp/storage-preflight-feature');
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

    public function test_preflight_status_endpoint_returns_service_payload(): void
    {
        $status = [
            'ready' => false,
            'blocking_count' => 2,
            'checks' => [
                [
                    'key' => 'config_complete',
                    'title' => 'Настройки публикации заполнены',
                    'required' => true,
                    'passed' => false,
                ],
            ],
            'manual_steps' => [],
            'summary' => 'Есть обязательные шаги.',
        ];

        $this->mock(LocalVkPreflightService::class, function (MockInterface $mock) use ($status) {
            $mock->shouldReceive('getStatus')->once()->andReturn($status);
        });

        $this->getJson(route('local.vk-publisher.preflight-status'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status.ready', false)
            ->assertJsonPath('status.blocking_count', 2)
            ->assertJsonPath('status.summary', 'Есть обязательные шаги.')
            ->assertJsonPath('status.checks.0.key', 'config_complete');
    }

    public function test_preflight_action_endpoint_executes_requested_action(): void
    {
        $status = [
            'ready' => true,
            'blocking_count' => 0,
            'checks' => [],
            'manual_steps' => [],
            'summary' => 'Все обязательные проверки пройдены.',
        ];

        $this->mock(LocalVkPreflightService::class, function (MockInterface $mock) use ($status) {
            $mock->shouldReceive('performAction')
                ->once()
                ->with('open_whatsapp')
                ->andReturn([
                    'ok' => true,
                    'action' => 'open_whatsapp',
                    'message' => 'Действие выполнено: open_whatsapp',
                    'status' => $status,
                ]);
        });

        $this->postJson(route('local.vk-publisher.preflight-action'), [
            'action' => 'open_whatsapp',
        ])->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('action', 'open_whatsapp')
            ->assertJsonPath('message', 'Действие выполнено: open_whatsapp')
            ->assertJsonPath('status.ready', true);
    }
}
