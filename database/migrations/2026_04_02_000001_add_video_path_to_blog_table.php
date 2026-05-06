<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'production';

    public function up(): void
    {
        $columns = Schema::connection('production')->getColumnListing('blog');

        if (!in_array('video_path', $columns)) {
            DB::connection('production')->statement(
                'ALTER TABLE `blog` ADD COLUMN `video_path` VARCHAR(500) NULL DEFAULT NULL'
            );
        }
    }

    public function down(): void
    {
        $columns = Schema::connection('production')->getColumnListing('blog');

        if (in_array('video_path', $columns)) {
            DB::connection('production')->statement('ALTER TABLE `blog` DROP COLUMN `video_path`');
        }
    }
};
