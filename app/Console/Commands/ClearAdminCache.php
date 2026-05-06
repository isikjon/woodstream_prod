<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ClearAdminCache extends Command
{
    protected $signature = 'admin:clear-cache';

    protected $description = 'Clear admin panel cached data';

    public function handle(): int
    {
        $keys = [
            'old_product_category_options',
            'old_product_style_options',
            'old_product_material_options',
            'old_product_city_options',
            'old_product_country_options',
            'old_product_booking_manager_options',
            'duty_manager_options',
            'request_manager_options',
            'client_manager_options',
        ];

        foreach ($keys as $key) {
            Cache::forget($key);
        }

        $this->info('Admin cache cleared successfully.');

        return Command::SUCCESS;
    }
}

