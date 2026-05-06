<?php

namespace Tests\Feature;

use App\Services\LocalVkAutomationService;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LocalVkAutomationIntervalTest extends TestCase
{
    protected string $testStoragePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testStoragePath = base_path('tests/tmp/storage-automation-interval');
        File::deleteDirectory($this->testStoragePath);
        File::ensureDirectoryExists($this->testStoragePath);

        $this->app->useStoragePath($this->testStoragePath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->testStoragePath);
        parent::tearDown();
    }

    public function test_automation_interval_accepts_fast_polling_values(): void
    {
        $service = app(LocalVkAutomationService::class);

        $status = $service->updateSettings([
            'interval_seconds' => 5,
        ]);

        $this->assertSame(5, $status['settings']['interval_seconds']);
        $this->assertFalse($status['settings']['auto_sync_enabled']);
        $this->assertFalse($status['settings']['auto_publish_enabled']);
    }
}
