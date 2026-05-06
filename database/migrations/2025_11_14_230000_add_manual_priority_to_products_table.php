<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('production')->table('products', function (Blueprint $table) {
            if (!Schema::connection('production')->hasColumn('products', 'manual_priority')) {
                $table->unsignedInteger('manual_priority')->nullable()->after('priority');
            }
        });
    }

    public function down(): void
    {
        Schema::connection('production')->table('products', function (Blueprint $table) {
            if (Schema::connection('production')->hasColumn('products', 'manual_priority')) {
                $table->dropColumn('manual_priority');
            }
        });
    }
};

