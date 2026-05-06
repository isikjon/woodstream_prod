<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function __construct()
    {
        $this->connection = env('TGVK_DB_CONNECTION', 'publishing');
    }

    public function up(): void
    {
        Schema::connection($this->connection)->create('telegram_vk_posts', function (Blueprint $table) {
            $table->id();
            $table->string('tg_unique_key')->unique();
            $table->string('tg_channel', 255)->index();
            $table->unsignedBigInteger('tg_message_id')->nullable()->index();
            $table->string('tg_media_group_id', 255)->nullable()->index();
            $table->string('tg_post_url')->nullable();
            $table->string('source', 32)->default('webhook')->index();
            $table->string('title')->nullable();
            $table->longText('text')->nullable();
            $table->json('images')->nullable();
            $table->json('videos')->nullable();
            $table->json('media_keys')->nullable();
            $table->longText('raw_payload')->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->unsignedInteger('publish_attempts')->default(0);
            $table->timestamp('publish_attempted_at')->nullable();
            $table->text('publish_error')->nullable();
            $table->bigInteger('vk_post_id')->nullable()->index();
            $table->timestamp('vk_published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('telegram_vk_posts');
    }
};
