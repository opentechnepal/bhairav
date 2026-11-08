<?php

return [
    'allow_unsigned_webhooks' => env('PAYMENTS_ALLOW_UNSIGNED_WEBHOOKS', false),

    'esewa' => [
        'merchant_code' => env('ESEWA_MERCHANT_CODE', 'EPAYTEST'),
        'secret_key' => env('ESEWA_SECRET_KEY'),
        'environment' => env('ESEWA_ENVIRONMENT', 'test'),
        'urls' => [
            'test' => [
                'form' => 'https://rc-epay.esewa.com.np/api/epay/main/v2/form',
                'status' => 'https://rc.esewa.com.np/api/epay/transaction/status/',
            ],
            'live' => [
                'form' => 'https://epay.esewa.com.np/api/epay/main/v2/form',
                'status' => 'https://esewa.com.np/api/epay/transaction/status/',
            ],
        ],
    ],
    'khalti' => [
        'secret_key' => env('KHALTI_SECRET_KEY'),
        'public_key' => env('KHALTI_PUBLIC_KEY'),
        'webhook_secret' => env('KHALTI_WEBHOOK_SECRET'),
        'environment' => env('KHALTI_ENVIRONMENT', 'test'),
        'urls' => [
            'test' => [
                'initiate' => 'https://dev.khalti.com/api/v2/epayment/initiate/',
                'lookup' => 'https://dev.khalti.com/api/v2/epayment/lookup/',
            ],
            'live' => [
                'initiate' => 'https://khalti.com/api/v2/epayment/initiate/',
                'lookup' => 'https://khalti.com/api/v2/epayment/lookup/',
            ],
        ],
    ],

    // TODO: wire up real credentials when IME Pay merchant account is approved.
    'imepay' => [
        'merchant_code' => env('IMEPAY_MERCHANT_CODE'),
        'merchant_name' => env('IMEPAY_MERCHANT_NAME'),
        'module' => env('IMEPAY_MODULE'),
        'username' => env('IMEPAY_USERNAME'),
        'password' => env('IMEPAY_PASSWORD'),
        'environment' => env('IMEPAY_ENVIRONMENT', 'test'),
    ],
];
