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
            if (!Schema::connection($this->connection)->hasColumn('chat_conversations', 'chat_type')) {
                $table->string('chat_type', 32)->default('website_open')->index()->after('status');
            }

            if (!Schema::connection($this->connection)->hasColumn('chat_conversations', 'access_mode')) {
                $table->string('access_mode', 32)->default('open')->index()->after('chat_type');
            }

            if (!Schema::connection($this->connection)->hasColumn('chat_conversations', 'chat_title')) {
                $table->string('chat_title')->nullable()->after('product_name');
            }

            if (!Schema::connection($this->connection)->hasColumn('chat_conversations', 'chat_group')) {
                $table->string('chat_group', 100)->nullable()->index()->after('chat_title');
            }

            if (!Schema::connection($this->connection)->hasColumn('chat_conversations', 'created_by_user_id')) {
                $table->unsignedBigInteger('created_by_user_id')->nullable()->index()->after('chat_group');
            }
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('chat_conversations', function (Blueprint $table) {
            if (Schema::connection($this->connection)->hasColumn('chat_conversations', 'created_by_user_id')) {
                $table->dropColumn('created_by_user_id');
            }

            if (Schema::connection($this->connection)->hasColumn('chat_conversations', 'chat_group')) {
                $table->dropColumn('chat_group');
            }

            if (Schema::connection($this->connection)->hasColumn('chat_conversations', 'chat_title')) {
                $table->dropColumn('chat_title');
            }

            if (Schema::connection($this->connection)->hasColumn('chat_conversations', 'access_mode')) {
                $table->dropColumn('access_mode');
            }

            if (Schema::connection($this->connection)->hasColumn('chat_conversations', 'chat_type')) {
                $table->dropColumn('chat_type');
            }
        });
    }
};
