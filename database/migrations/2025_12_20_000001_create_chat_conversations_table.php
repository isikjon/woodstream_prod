<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'production';

    public function up(): void
    {
        Schema::connection($this->connection)->create('chat_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 64)->index();
            $table->string('visitor_name')->nullable();
            $table->string('visitor_email')->nullable();
            $table->string('visitor_phone')->nullable();
            $table->string('visitor_ip', 45)->nullable();
            $table->string('visitor_user_agent')->nullable();
            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->string('product_name')->nullable();
            $table->unsignedBigInteger('duty_manager_id')->nullable()->index();
            $table->enum('status', ['active', 'waiting', 'closed'])->default('active')->index();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamp('manager_joined_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('messages_count')->default(0);
            $table->unsignedInteger('unread_count')->default(0);
            $table->timestamps();

            $table->foreign('duty_manager_id')
                ->references('id')
                ->on('duty_managers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('chat_conversations');
    }
};
