<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'telegram' => [
        'bot_token'           => env('TELEGRAM_BOT_TOKEN'),
        'post_bot_token'      => env('TELEGRAM_POST_BOT_TOKEN'),
        'additional_chat_ids' => env('TELEGRAM_ADDITIONAL_CHAT_IDS', ''),
        'public_blog_import_enabled' => env('TELEGRAM_PUBLIC_BLOG_IMPORT_ENABLED', false),
        // База API. Для прямого доступа: https://api.telegram.org
        // Если хостинг блокирует Telegram — указать URL Cloudflare Worker-прокси,
        // например https://woodstream-tg-proxy.your-name.workers.dev
        'api_url'             => env('TELEGRAM_API_URL', 'https://api.telegram.org'),
    ],

    'vk' => [
        'access_token' => env('VK_ACCESS_TOKEN'),
        'community_id' => env('VK_COMMUNITY_ID'),
        'channel_id'   => env('VK_CHANNEL_ID'),
        'api_version'  => '5.199',
    ],

    'novofon' => [
        'api_key' => env('NOVOFON_API_KEY'),
        'scenario_id' => env('NOVOFON_SCENARIO_ID'),
    ],

    'whatsapp' => [
        'api_url' => env('WHATSAPP_API_URL', 'https://api.green-api.com'),
        'id_instance' => env('WHATSAPP_ID_INSTANCE'),
        'api_token_instance' => env('WHATSAPP_API_TOKEN_INSTANCE'),
        'group_id' => env('WHATSAPP_GROUP_ID'),
    ],

];
