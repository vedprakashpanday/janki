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

    'meta_social' => [
        'version' => env('META_GRAPH_VERSION', 'v21.0'),
        'pages' => [
            'janki_villa' => [
                'name'          => 'Janki Villa Darbhanga',
                'fb_page_id'    => env('META_JV_FB_PAGE_ID'),
                'ig_account_id' => env('META_JV_IG_ACCOUNT_ID'),
                'access_token'  => env('META_JV_ACCESS_TOKEN'),
            ],
            'amitabh_builders' => [
                'name'          => 'Amitabh Builders & Developers Pvt Ltd',
                'fb_page_id'    => env('META_AB_FB_PAGE_ID'),
                'ig_account_id' => env('META_AB_IG_ACCOUNT_ID'),
                'access_token'  => env('META_AB_ACCESS_TOKEN'),
            ],
        ],
    ],

];
