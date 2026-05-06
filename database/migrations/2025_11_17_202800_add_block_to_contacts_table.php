<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('production')->table('contacts', function (Blueprint $table) {
            $table->integer('block')->default(1)->after('order');
        });
    }

    public function down(): void
    {
        Schema::connection('production')->table('contacts', function (Blueprint $table) {
            $table->dropColumn('block');
        });
    }
};

