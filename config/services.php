<?php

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

    'paystack' => [
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
        'restricted_key' => env('PAYSTACK_RESTRICTED_KEY'),
        'callback_url' => env('PAYSTACK_CALLBACK_URL', 'https://kisiitv.co.ke/donations/callback/paystack'),
    ],

    'payhero' => [
        'enabled' => env('PAYHERO_ENABLED', true),
        'username' => env('PAYHERO_API_USERNAME', 'xfPEMLyspj9XB7ZPQ42v'),
        'password' => env('PAYHERO_API_PASSWORD', 'jqdkkZxHvMWlUbbCWk0F7XL0s4i5kITUNrD7DSR5'),
        'basic_token' => env('PAYHERO_BASIC_TOKEN', 'eGZQRU1MeXNwajlYQjdaUFE0MnY6anFka2taeEh2TVdsVWJiQ1drMEY3WEwwczRpNWtJVFVOckQ3RFNSNQ=='),
        'channel_id' => env('PAYHERO_CHANNEL_ID', '17238'),
        'provider' => env('PAYHERO_PROVIDER', 'm-pesa'),
        'callback_url' => env('PAYHERO_CALLBACK_URL', 'https://kisiitv.co.ke/payhero/callback'),
    ],

    'mpesa_checkout' => [
        'enabled' => env('MPESA_CHECKOUT_ENABLED', true),
        'environment' => env('MPESA_CHECKOUT_ENV', 'live'),
        'consumer_key' => env('MPESA_CHECKOUT_CONSUMER_KEY', 'DOdE11PAg9kPUt1ZJHi1Z1aRJe50eC50GdVZzjAOZ4f3poCA'),
        'consumer_secret' => env('MPESA_CHECKOUT_CONSUMER_SECRET', 'jd9yJgvsWtjFdsSBhhwVSjnwlNvGGYgF0aAQhblArZhwMV11EM61xTSFaXSPBMZL'),
        'passkey' => env('MPESA_CHECKOUT_PASSKEY', 'aa666255a11c4923c7cd9c76c5b7e308b0b5d28cc409cac98259403ffd5398c0'),
        'shortcode' => env('MPESA_CHECKOUT_SHORTCODE', '3573723'),
        'party_b' => env('MPESA_CHECKOUT_PARTY_B', '3573723'),
        'transaction_type' => env('MPESA_CHECKOUT_TRANSACTION_TYPE', 'CustomerPayBillOnline'),
        'account_reference' => env('MPESA_CHECKOUT_ACCOUNT_REFERENCE', 'KISIITV'),
        'callback_url' => env('MPESA_CHECKOUT_CALLBACK_URL', 'https://kisiitv.co.ke/mpesa/checkout/callback'),
    ],

    'sms' => [
        'driver' => env('SMS_DRIVER', 'textsms'),
        'sender_id' => env('SMS_SENDER_ID', 'TextSMS'),
        'textsms_api_key' => env('TEXTSMS_API_KEY', '3dd298222c1ce227857fda7b42e97377'),
        'textsms_partner_id' => env('TEXTSMS_PARTNER_ID', '14712'),
        'textsms_shortcode' => env('TEXTSMS_SHORTCODE', 'TextSMS'),
        'textsms_host' => env('TEXTSMS_HOST', 'sms.textsms.co.ke'),
        'africastalking_username' => env('AFRICASTALKING_USERNAME'),
        'africastalking_api_key' => env('AFRICASTALKING_API_KEY'),
        'webhook_url' => env('SMS_WEBHOOK_URL'),
        'webhook_api_key' => env('SMS_WEBHOOK_API_KEY'),
    ],

];
