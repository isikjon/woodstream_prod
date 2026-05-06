<?php

if (!function_exists('page_content')) {
    function page_content(string $page, string $key, $default = ''): string
    {
        return \App\Models\PageContent::get($page, $key, $default);
    }
}

if (!function_exists('page_contents')) {
    function page_contents(string $page, ?string $group = null): \Illuminate\Support\Collection
    {
        return \App\Models\PageContent::getAll($page, $group);
    }
}

