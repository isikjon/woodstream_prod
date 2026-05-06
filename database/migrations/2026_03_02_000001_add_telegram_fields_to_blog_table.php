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

        if (!in_array('telegram_message_id', $columns)) {
            DB::connection('production')->statement(
                'ALTER TABLE `blog` ADD COLUMN `telegram_message_id` BIGINT NULL DEFAULT NULL'
            );
        }

        if (!in_array('telegram_channel_id', $columns)) {
            DB::connection('production')->statement(
                'ALTER TABLE `blog` ADD COLUMN `telegram_channel_id` BIGINT NULL DEFAULT NULL'
            );
        }

        if (!in_array('telegram_media_group_id', $columns)) {
            DB::connection('production')->statement(
                'ALTER TABLE `blog` ADD COLUMN `telegram_media_group_id` VARCHAR(64) NULL DEFAULT NULL'
            );
        }

        try {
            DB::connection('production')->statement(
                'CREATE INDEX `idx_blog_tg_channel_msg` ON `blog` (`telegram_channel_id`, `telegram_message_id`)'
            );
        } catch (\Exception $e) {
            // index already exists
        }

        try {
            DB::connection('production')->statement(
                'CREATE INDEX `idx_blog_tg_media_group` ON `blog` (`telegram_media_group_id`)'
            );
        } catch (\Exception $e) {
            // index already exists
        }
    }

    public function down(): void
    {
        try {
            DB::connection('production')->statement('DROP INDEX `idx_blog_tg_channel_msg` ON `blog`');
        } catch (\Exception $e) {}

        try {
            DB::connection('production')->statement('DROP INDEX `idx_blog_tg_media_group` ON `blog`');
        } catch (\Exception $e) {}

        $columns = Schema::connection('production')->getColumnListing('blog');

        if (in_array('telegram_message_id', $columns)) {
            DB::connection('production')->statement('ALTER TABLE `blog` DROP COLUMN `telegram_message_id`');
        }
        if (in_array('telegram_channel_id', $columns)) {
            DB::connection('production')->statement('ALTER TABLE `blog` DROP COLUMN `telegram_channel_id`');
        }
        if (in_array('telegram_media_group_id', $columns)) {
            DB::connection('production')->statement('ALTER TABLE `blog` DROP COLUMN `telegram_media_group_id`');
        }
    }
};
