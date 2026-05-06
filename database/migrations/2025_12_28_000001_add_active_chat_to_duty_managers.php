<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'production';

    public function up(): void
    {
        Schema::connection($this->connection)->table('duty_managers', function (Blueprint $table) {
            $table->unsignedBigInteger('active_chat_id')->nullable()->after('telegram_chat_id');
            
            $table->foreign('active_chat_id')
                ->references('id')
                ->on('chat_conversations')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('duty_managers', function (Blueprint $table) {
            $table->dropForeign(['active_chat_id']);
            $table->dropColumn('active_chat_id');
        });
    }
};
