<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && !Schema::hasColumn('products', 'avatar_sizes')) {
            Schema::table('products', function (Blueprint $table) {
                $table->json('avatar_sizes')->nullable()->after('original_avatar');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'avatar_sizes')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('avatar_sizes');
            });
        }
    }
};
