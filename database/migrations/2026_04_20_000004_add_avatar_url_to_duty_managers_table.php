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
            if (!Schema::connection($this->connection)->hasColumn('duty_managers', 'avatar_url')) {
                $table->string('avatar_url')->nullable()->after('telegram_chat_id');
            }
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('duty_managers', function (Blueprint $table) {
            if (Schema::connection($this->connection)->hasColumn('duty_managers', 'avatar_url')) {
                $table->dropColumn('avatar_url');
            }
        });
    }
};

