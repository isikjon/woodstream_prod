<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'production';

    public function up(): void
    {
        if (Schema::connection($this->connection)->hasTable('chat_conversation_events')) {
            return;
        }

        Schema::connection($this->connection)->create('chat_conversation_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conversation_id')->index();
            $table->string('event_type', 64)->index();
            $table->string('description')->nullable();
            $table->unsignedBigInteger('actor_user_id')->nullable()->index();
            $table->unsignedBigInteger('actor_manager_id')->nullable()->index();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'created_at'], 'chat_conv_events_conv_created_idx');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('chat_conversation_events');
    }
};
