<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'production';

    public function up(): void
    {
        if (Schema::connection($this->connection)->hasTable('chat_conversation_participants')) {
            return;
        }

        Schema::connection($this->connection)->create('chat_conversation_participants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conversation_id')->index();
            $table->unsignedBigInteger('manager_id')->index();
            $table->string('role', 20)->default('member');
            $table->timestamps();

            $table->unique(['conversation_id', 'manager_id'], 'chat_conv_participants_unique');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('chat_conversation_participants');
    }
};

