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

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'sms' => [
        'reve' => [
            'url' => env('SMS_REVE_URL'),
            'api_key' => env('SMS_REVE_API_KEY'),
            'secret_key' => env('SMS_REVE_SECRET_KEY'),
            'sender_id' => env('SMS_REVE_SENDER_ID'),
        ],
        'elitbuz' => [
            'url' => env('SMS_ELITBUZ_URL'),
            'api_key' => env('SMS_ELITBUZ_API_KEY'),
            'sender_id' => env('SMS_ELITBUZ_SENDER_ID'),
        ],
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
