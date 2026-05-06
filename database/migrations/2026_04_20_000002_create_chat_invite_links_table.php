<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'production';

    public function up(): void
    {
        if (Schema::connection($this->connection)->hasTable('chat_invite_links')) {
            return;
        }

        Schema::connection($this->connection)->create('chat_invite_links', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('token', 120)->unique();
            $table->string('chat_group', 100)->nullable()->index();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('conversation_id')->nullable()->index();
            $table->unsignedBigInteger('created_by_user_id')->nullable()->index();
            $table->boolean('require_name')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('uses_count')->default(0);
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('chat_invite_links');
    }
};
