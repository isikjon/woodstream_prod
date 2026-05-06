<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'production';

    public function up(): void
    {
        Schema::connection($this->connection)->table('chat_conversations', function (Blueprint $table) {
            $table->string('telegram_message_id')->nullable()->after('duty_manager_id');
            $table->string('telegram_chat_id')->nullable()->after('telegram_message_id');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('chat_conversations', function (Blueprint $table) {
            $table->dropColumn(['telegram_message_id', 'telegram_chat_id']);
        });
    }
};
