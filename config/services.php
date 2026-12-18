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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'forumium' => [
        'url' => env('FORUMIUM_URL'),
        'secret' => env('FORUMIUM_SSO_SECRET'),
    ],

    'vapid' => [
        'public_key'  => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject'     => env('VAPID_SUBJECT', 'mailto:support@inixindobdg.co.id'),
    ],

    'telegram_pickup_driver' => [
        'bot_token'      => env('TELEGRAM_PICKUP_BOT_TOKEN'),
        'chat_id'        => env('TELEGRAM_PICKUP_CHAT_ID'),
        'webhook_url'    => env('TELEGRAM_PICKUP_WEBHOOK_URL'),
        'webhook_secret' => env('TELEGRAM_PICKUP_WEBHOOK_SECRET', env('TELEGRAM_WEBHOOK_SECRET')),
    ],

    'telegram_koordinasi_ob' => [
        'bot_token'      => env('TELEGRAM_KOORDINASI_OB_BOT_TOKEN'),
        'group_id'       => env('TELEGRAM_KOORDINASI_OB_GROUP_ID'),
        'webhook_url'    => env('TELEGRAM_KOORDINASI_OB_WEBHOOK_URL'),
        'webhook_secret' => env('TELEGRAM_KOORDINASI_OB_WEBHOOK_SECRET', env('TELEGRAM_WEBHOOK_SECRET')),
    ],

    'telegram' => [
        'bot_token'      => env('TELEGRAM_BOT_TOKEN'),
        'group_id'       => env('TELEGRAM_GROUP_ID'),
        'webhook_url'    => env('TELEGRAM_WEBHOOK_URL'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    ],

    'fonnte' => [
        'url'          => env('FONNTE_URL', 'https://api.fonnte.com/send'),
        'api_key'      => env('FONNTE_API_KEY'),
        'api_token'    => env('FONNTE_API_TOKEN', env('FONNTE_API_KEY')),
        'target_group' => env('FONNTE_TARGET_GROUP', '120363418574215044@g.us'),
    ],

    'moodle' => [
        'url'          => env('MOODLE_URL'),
        'token'        => env('MOODLE_TOKEN'),
        'api_url'      => env('MOODLE_API_URL'),
        'api_username' => env('MOODLE_API_USERNAME'),
        'api_password' => env('MOODLE_API_PASSWORD'),
    ],

    'internal_api' => [
        'username'     => env('API_USERNAME'),
        'password'     => env('API_PASSWORD'),
        'ticket_token' => env('INTERNAL_TICKET_TOKEN'),
    ],

    'external_web' => [
        'webhook_token'          => env('EXTERNAL_WEB_WEBHOOK_TOKEN'),
        'previous_webhook_token' => env('EXTERNAL_WEB_WEBHOOK_PREVIOUS_TOKEN'),
        'hmac_secret'            => env('EXTERNAL_WEB_HMAC_SECRET'),
        'hmac_window_seconds'    => (int) env('EXTERNAL_WEB_HMAC_WINDOW', 300),
    ],

    'website_inix' => [
        'url'                => rtrim((string) env('WEBSITE_INIX_API_URL', 'https://inixindobdg.co.id/api'), '/'),
        'token'              => (string) env('INIXCOFFEE_TO_WEBSITE_TOKEN', ''),
        'connect_timeout'    => (int) env('WEBSITE_INIX_CONNECT_TIMEOUT', 5),
        'timeout'            => (int) env('WEBSITE_INIX_TIMEOUT', 10),
        'articles_cache_ttl' => (int) env('WEBSITE_INIX_ARTICLES_CACHE_TTL', 300),
    ],

    'inixlatte' => [
        'url' => rtrim((string) env('INIXLATTE_URL', 'https://latte.inixindobdg.co.id'), '/'),
    ],
];
