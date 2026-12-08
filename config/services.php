<?php

$phpCaBundle = ini_get('curl.cainfo') ?: ini_get('openssl.cafile');
$xamppCaBundle = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'..'.DIRECTORY_SEPARATOR.'apache'.DIRECTORY_SEPARATOR.'bin'.DIRECTORY_SEPARATOR.'curl-ca-bundle.crt';
$defaultAdelyaCaBundle = is_string($phpCaBundle) && $phpCaBundle !== '' && is_file($phpCaBundle)
    ? $phpCaBundle
    : (is_file($xamppCaBundle) ? realpath($xamppCaBundle) : null);

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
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

    'adelya' => [
        'api_url' => env('ADELYA_API_URL'),
        'api_key' => env('ADELYA_API_KEY'),
        'username' => env('ADELYA_API_USERNAME'),
        'password' => env('ADELYA_API_PASSWORD'),
        'image_url' => env('ADELYA_IMAGE_URL'),
        'timeout' => (int) env('ADELYA_TIMEOUT', 10),
        'connect_timeout' => (int) env('ADELYA_CONNECT_TIMEOUT', 3),
        'http_proxy' => env('ADELYA_HTTP_PROXY'),
        'ca_bundle' => env('ADELYA_CA_BUNDLE', $defaultAdelyaCaBundle),
        'image_host' => parse_url((string) env('ADELYA_IMAGE_URL', ''), PHP_URL_HOST) ?: null,
    ],

];
