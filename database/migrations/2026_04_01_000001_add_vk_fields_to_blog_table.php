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

        if (!in_array('vk_channel_post_id', $columns)) {
            DB::connection('production')->statement(
                'ALTER TABLE `blog` ADD COLUMN `vk_channel_post_id` BIGINT NULL DEFAULT NULL'
            );
        }

        if (!in_array('vk_wall_post_id', $columns)) {
            DB::connection('production')->statement(
                'ALTER TABLE `blog` ADD COLUMN `vk_wall_post_id` BIGINT NULL DEFAULT NULL'
            );
        }

        if (!in_array('posted_to_vk_channel_at', $columns)) {
            DB::connection('production')->statement(
                'ALTER TABLE `blog` ADD COLUMN `posted_to_vk_channel_at` TIMESTAMP NULL DEFAULT NULL'
            );
        }

        if (!in_array('posted_to_vk_wall_at', $columns)) {
            DB::connection('production')->statement(
                'ALTER TABLE `blog` ADD COLUMN `posted_to_vk_wall_at` TIMESTAMP NULL DEFAULT NULL'
            );
        }
    }

    public function down(): void
    {
        $columns = Schema::connection('production')->getColumnListing('blog');

        foreach (['vk_channel_post_id', 'vk_wall_post_id', 'posted_to_vk_channel_at', 'posted_to_vk_wall_at'] as $col) {
            if (in_array($col, $columns)) {
                DB::connection('production')->statement("ALTER TABLE `blog` DROP COLUMN `{$col}`");
            }
        }
    }
};
