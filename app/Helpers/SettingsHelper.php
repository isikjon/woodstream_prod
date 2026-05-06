<?php

if (!function_exists('setting')) {
    function setting(string $key, $default = ''): string
    {
        static $settings = [];
        
        if (empty($settings)) {
            $settings = \Illuminate\Support\Facades\DB::connection('production')
                ->table('settings')
                ->pluck('value', 'slug')
                ->toArray();
        }
        
        return $settings[$key] ?? $default;
    }
}

