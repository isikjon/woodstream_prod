<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Http\Middleware\ShareCategories;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BlogTelegramImportBlockTest extends TestCase
{
    protected string $dbPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dbPath = base_path('tests/tmp/blog-public.sqlite');
        File::ensureDirectoryExists(dirname($this->dbPath));
        @unlink($this->dbPath);
        touch($this->dbPath);

        Config::set('database.connections.production', [
            'driver' => 'sqlite',
            'database' => $this->dbPath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        DB::purge('production');
        DB::reconnect('production');

        Schema::connection('production')->create('blog', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
            $table->text('text')->nullable();
            $table->string('image')->nullable();
            $table->string('tags')->nullable();
            $table->string('type')->nullable();
            $table->boolean('status')->default(1);
            $table->integer('order')->default(0);
            $table->string('telegram_message_id')->nullable();
            $table->string('telegram_channel_id')->nullable();
            $table->string('telegram_media_group_id')->nullable();
            $table->string('vk_channel_post_id')->nullable();
            $table->string('vk_wall_post_id')->nullable();
            $table->timestamp('posted_to_vk_channel_at')->nullable();
            $table->timestamp('posted_to_vk_wall_at')->nullable();
            $table->string('video_path')->nullable();
            $table->timestamps();
        });

        Schema::connection('production')->create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->text('value')->nullable();
        });

        Schema::create('modals', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->nullable();
            $table->string('title')->nullable();
            $table->text('content')->nullable();
            $table->string('button_1_text')->nullable();
            $table->string('button_1_url')->nullable();
            $table->string('button_1_type')->nullable();
            $table->string('button_2_text')->nullable();
            $table->string('button_2_url')->nullable();
            $table->string('button_2_type')->nullable();
            $table->string('image')->nullable();
            $table->string('image_mobile')->nullable();
            $table->string('url')->nullable();
            $table->boolean('is_active')->default(false);
            $table->boolean('is_fixed')->default(false);
            $table->integer('delay_seconds')->default(0);
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        Config::set('services.telegram.public_blog_import_enabled', false);
        $this->withoutMiddleware(ShareCategories::class);
    }

    protected function tearDown(): void
    {
        DB::purge('production');
        @unlink($this->dbPath);
        parent::tearDown();
    }

    public function test_blog_index_hides_telegram_imported_posts(): void
    {
        Blog::create([
            'name' => 'Ручная статья',
            'slug' => 'manual-post',
            'text' => 'manual text',
            'type' => 'article',
            'status' => 1,
        ]);

        Blog::create([
            'name' => 'Телеграм статья',
            'slug' => 'telegram-post',
            'text' => 'telegram text',
            'type' => 'article',
            'status' => 1,
            'telegram_message_id' => '616340',
            'telegram_channel_id' => '-1001234567890',
        ]);

        $response = $this->get(route('blog'));

        $response->assertOk();
        $response->assertSee('Ручная статья');
        $response->assertDontSee('Телеграм статья');
    }

    public function test_blog_show_returns_404_for_telegram_imported_post(): void
    {
        Blog::create([
            'name' => 'Телеграм статья',
            'slug' => 'telegram-post',
            'text' => 'telegram text',
            'type' => 'article',
            'status' => 1,
            'telegram_message_id' => '616340',
            'telegram_channel_id' => '-1001234567890',
        ]);

        $response = $this->get(route('blog.show', 'telegram-post'));

        $response->assertNotFound();
    }

    public function test_direct_telegram_import_endpoint_is_blocked_by_default(): void
    {
        $response = $this->postJson(route('telegram.import.post'), [
            'title' => 'Telegram import',
            'content' => 'Should never be imported into blog',
            'telegram_message_id' => '777',
        ]);

        $response->assertStatus(410)
            ->assertJsonPath('blocked', true);

        $this->assertSame(0, Blog::count());
    }
}
