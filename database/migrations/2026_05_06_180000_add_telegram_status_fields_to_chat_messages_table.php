<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'production';

    public function up(): void
    {
        Schema::connection($this->connection)->table('chat_messages', function (Blueprint $table) {
            $table->string('telegram_status_chat_id')->nullable()->after('read_at');
            $table->string('telegram_status_message_id')->nullable()->after('telegram_status_chat_id');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('chat_messages', function (Blueprint $table) {
            $table->dropColumn(['telegram_status_chat_id', 'telegram_status_message_id']);
        });
    }
};
